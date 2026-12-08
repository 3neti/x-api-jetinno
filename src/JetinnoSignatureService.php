<?php

declare(strict_types=1);

namespace LBHurtado\XApiJetinno;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Throwable;

final class JetinnoSignatureService
{
    /** @param array<string, mixed> $data @param list<string>|null $signedFields */
    public function sign(string $username, string $time, array $data, ?string $apiKey = null, ?array $signedFields = null): string
    {
        $parameters = ['username' => $username, 'time' => $time];
        foreach ($data as $key => $value) {
            if (($signedFields !== null && ! in_array($key, $signedFields, true)) || $value === null) {
                continue;
            }
            if (! is_string($key) || (! is_string($value) && ! is_int($value))) {
                throw new InvalidArgumentException('Jetinno signature fields must be scalar strings or integers.');
            }
            if (in_array($key, ['username', 'time', 'sign', 'data'], true)) {
                throw new InvalidArgumentException('Jetinno business data contains a reserved signature field.');
            }
            $parameters[$key] = (string) $value;
        }
        ksort($parameters, SORT_STRING);
        $pairs = [];
        foreach ($parameters as $key => $value) {
            $pairs[] = $key.'='.$value;
        }

        return strtoupper(md5(implode('&', $pairs).($apiKey ?? (string) config('jetinno.api_key'))));
    }

    /** @param array<string, mixed> $data @param list<string> $signedFields */
    public function isValid(string $username, string $time, array $data, string $signature, array $signedFields): bool
    {
        try {
            return hash_equals($this->sign($username, $time, $data, signedFields: $signedFields), strtoupper($signature));
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function isFresh(string $time): bool
    {
        if (preg_match('/^[0-9]{14}$/D', $time) !== 1) {
            return false;
        }
        try {
            $timestamp = CarbonImmutable::createFromFormat('!YmdHis', $time, (string) config('jetinno.timezone', 'Asia/Manila'));
            if ($timestamp === false || $timestamp->format('YmdHis') !== $time) {
                return false;
            }
            $offset = $timestamp->getTimestamp() - now()->getTimestamp();

            return $offset <= 30 && $offset >= -1 * (int) config('jetinno.timestamp_tolerance_seconds', 300);
        } catch (Throwable) {
            return false;
        }
    }

    /** @param array{username: string, time: string, data: array<string,mixed>, sign: string} $envelope @param list<string> $signedFields */
    public function verifiesEnvelope(array $envelope, array $signedFields): bool
    {
        foreach ($signedFields as $field) {
            if (! array_key_exists($field, $envelope['data']) || $envelope['data'][$field] === null || $envelope['data'][$field] === '') {
                return false;
            }
        }

        return hash_equals((string) config('jetinno.username'), $envelope['username'])
            && $this->isFresh($envelope['time'])
            && $this->isValid($envelope['username'], $envelope['time'], $envelope['data'], $envelope['sign'], $signedFields);
    }
}

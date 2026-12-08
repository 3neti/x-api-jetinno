<?php

namespace LBHurtado\XApiJetinno;

class JetinnoSignatureService
{
    public function sign(string $username, string $time, string $data, ?string $apiKey = null): string
    {
        return strtoupper(md5($this->canonicalPayload($username, $time, $data, $apiKey)));
    }

    public function isValid(string $username, string $time, string $data, string $signature): bool
    {
        return hash_equals($this->sign($username, $time, $data), strtoupper($signature));
    }

    public function isFresh(string $time): bool
    {
        if (! ctype_digit($time)) {
            return false;
        }

        $offset = (int) $time - now()->timestamp;

        return $offset <= 30 && $offset >= -1 * (int) config('jetinno.timestamp_tolerance_seconds');
    }

    /** @param array{username: string, time: string, data: string, sign: string} $envelope */
    public function verifiesEnvelope(array $envelope): bool
    {
        return hash_equals((string) config('jetinno.username'), $envelope['username'])
            && $this->isFresh($envelope['time'])
            && $this->isValid($envelope['username'], $envelope['time'], $envelope['data'], $envelope['sign']);
    }

    private function canonicalPayload(string $username, string $time, string $data, ?string $apiKey = null): string
    {
        return sprintf('username=%s&time=%s&data=%s&key=%s', $username, $time, $data, $apiKey ?? config('jetinno.api_key'));
    }
}

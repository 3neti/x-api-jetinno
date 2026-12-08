<?php

declare(strict_types=1);

namespace LBHurtado\XApiJetinno;

use DomainException;
use Illuminate\Support\Facades\Http;
use LBHurtado\XApi\Contracts\AuthorizationDelivery;

final readonly class JetinnoAuthorizationDelivery implements AuthorizationDelivery
{
    public function __construct(private JetinnoSignatureService $signature) {}

    public function deliver(string $deviceNo, string $orderNo, array $metadata, array $connection = []): void
    {
        if ($connection !== [] && (! is_string($connection['username'] ?? null) || $connection['username'] === '' || ! is_string($connection['api_key'] ?? null) || $connection['api_key'] === '' || ! is_array($connection['allowed_notify_hosts'] ?? null))) {
            throw new DomainException('The selected Jetinno connection is incomplete.');
        }
        $url = $metadata['jetinno_notify_url'] ?? null;
        $host = is_string($url) ? parse_url($url, PHP_URL_HOST) : null;
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false || parse_url($url, PHP_URL_SCHEME) !== 'https' || ! is_string($host) || ! in_array($host, ($connection['allowed_notify_hosts'] ?? config('jetinno.allowed_notify_hosts', [])), true)) {
            throw new DomainException('The Jetinno notification address is not configured.');
        }
        $amount = $metadata['x_api_amount_minor'] ?? null;
        if (! is_int($amount) || $amount <= 0) {
            throw new DomainException('The confirmed payment amount is unavailable.');
        }
        $data = [
            'deviceNo' => $deviceNo,
            'orderNo' => $orderNo,
            'orderAmount' => (string) $amount,
            'payType' => (string) ($metadata['jetinno_pay_type'] ?? '1001'),
            'payStatus' => 'PAYSUCCESS',
        ];
        $time = now((string) config('jetinno.timezone', 'Asia/Manila'))->format('YmdHis');
        $username = (string) ($connection['username'] ?? config('jetinno.username'));
        $apiKey = (string) ($connection['api_key'] ?? config('jetinno.api_key'));
        $response = Http::connectTimeout((int) config('jetinno.callback_connect_timeout_seconds', 2))
            ->timeout((int) config('jetinno.callback_timeout_seconds', 5))
            ->post($url, ['username' => $username, 'time' => $time, 'data' => $data, 'sign' => $this->signature->sign($username, $time, $data, $apiKey)])
            ->throw();
        if ($response->json('returnCode') !== 'SUCCESS') {
            throw new DomainException('Jetinno did not acknowledge the authorization.');
        }
    }
}

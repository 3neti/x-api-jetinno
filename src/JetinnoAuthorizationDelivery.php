<?php

declare(strict_types=1);

namespace LBHurtado\XApiJetinno;

use DomainException;
use Illuminate\Support\Facades\Http;
use LBHurtado\XApi\Contracts\AuthorizationDelivery;

final readonly class JetinnoAuthorizationDelivery implements AuthorizationDelivery
{
    public function __construct(private JetinnoSignatureService $signature) {}

    public function deliver(string $deviceNo, string $orderNo, array $metadata): void
    {
        $url = $metadata['jetinno_notify_url'] ?? null;
        $host = is_string($url) ? parse_url($url, PHP_URL_HOST) : null;
        if (! is_string($url) || filter_var($url, FILTER_VALIDATE_URL) === false || parse_url($url, PHP_URL_SCHEME) !== 'https' || ! is_string($host) || ! in_array($host, config('jetinno.allowed_notify_hosts', []), true)) {
            throw new DomainException('The Jetinno notification address is not configured.');
        }
        $data = json_encode(['deviceNo' => $deviceNo, 'orderNo' => $orderNo, (string) config('jetinno.authorization_status_field') => (string) config('jetinno.authorization_success_value')], JSON_THROW_ON_ERROR);
        $time = (string) now()->timestamp;
        $username = (string) config('jetinno.username');
        Http::connectTimeout((int) config('jetinno.callback_connect_timeout_seconds', 2))
            ->timeout((int) config('jetinno.callback_timeout_seconds', 5))
            ->post($url, ['username' => $username, 'time' => $time, 'data' => $data, 'sign' => $this->signature->sign($username, $time, $data)])
            ->throw();
    }
}

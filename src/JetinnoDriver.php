<?php

declare(strict_types=1);

namespace LBHurtado\XApiJetinno;

use LBHurtado\XApi\Contracts\AuthorizationDelivery;
use LBHurtado\XApi\Contracts\Driver;

final readonly class JetinnoDriver implements AuthorizationDelivery, Driver
{
    public function __construct(private JetinnoAuthorizationDelivery $delivery) {}

    public function key(): string
    {
        return 'jetinno';
    }

    public function deliver(string $deviceNo, string $orderNo, array $metadata, array $connection = []): void
    {
        $this->delivery->deliver($deviceNo, $orderNo, $metadata, $connection);
    }
}

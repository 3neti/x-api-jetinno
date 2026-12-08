<?php

declare(strict_types=1);

namespace LBHurtado\XApiJetinno\Contracts;

use LBHurtado\XApiJetinno\QrCodePayload;
use LBHurtado\XApiJetinno\QrResult;

interface MachineSales
{
    public function issue(QrCodePayload $payload): QrResult;

    /** @param array<string, mixed> $payload */
    public function recordDispensingResult(string $deviceNo, string $orderNo, bool $successful, array $payload): void;

    /** @param array<string, mixed> $payload */
    public function requestRefundReview(string $deviceNo, string $orderNo, string $reason, array $payload): void;
}

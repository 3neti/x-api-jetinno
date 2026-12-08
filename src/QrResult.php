<?php

declare(strict_types=1);

namespace LBHurtado\XApiJetinno;

final readonly class QrResult
{
    public function __construct(public string $qrContent) {}
}

<?php

declare(strict_types=1);

namespace LBHurtado\XApiJetinno;

use LBHurtado\XApi\Contracts\Driver;

final class JetinnoDriver implements Driver
{
    public function key(): string
    {
        return 'jetinno';
    }
}

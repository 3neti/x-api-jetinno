<?php

declare(strict_types=1);

namespace LBHurtado\XApiJetinno;

use Illuminate\Support\ServiceProvider;
use LBHurtado\XApi\DriverRegistry;

final class JetinnoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/jetinno.php', 'jetinno');
    }

    public function boot(DriverRegistry $registry): void
    {
        $registry->register($this->app->make(JetinnoDriver::class));
        if (config('jetinno.enabled', false)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/jetinno.php');
        }
    }
}

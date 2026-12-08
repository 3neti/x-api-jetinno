<?php

declare(strict_types=1);

$loader = require getenv('X_API_TEST_AUTOLOAD') ?: __DIR__.'/../vendor/autoload.php';
if ($source = getenv('X_API_TEST_CORE_SOURCE')) {
    $loader->addPsr4('LBHurtado\\XApi\\', $source);
}
$loader->addPsr4('LBHurtado\\XApiJetinno\\', __DIR__.'/../src');

use LBHurtado\XApi\XApiServiceProvider;
use LBHurtado\XApiJetinno\JetinnoServiceProvider;
use Orchestra\Testbench\TestCase;

final class DisabledJetinnoRoutesTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [XApiServiceProvider::class, JetinnoServiceProvider::class];
    }

    public function test_vendor_endpoints_are_unavailable_by_default(): void
    {
        $this->postJson('/jetinno/getQrCode', [])->assertNotFound();
        $this->postJson('/jetinno/productdone', [])->assertNotFound();
        $this->postJson('/jetinno/refund', [])->assertNotFound();
    }
}

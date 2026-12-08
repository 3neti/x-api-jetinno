<?php

declare(strict_types=1);

require_once __DIR__.'/../src/JetinnoSignatureService.php';

use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use LBHurtado\XApiJetinno\JetinnoSignatureService;
use PHPUnit\Framework\TestCase;

final class JetinnoSignatureTest extends TestCase
{
    protected function setUp(): void
    {
        $container = new Container;
        Container::setInstance($container);
        $container->instance('config', new Repository(['jetinno' => ['api_key' => 'test-api-key']]));
    }

    public function test_it_accepts_the_known_signature_and_rejects_a_changed_signature(): void
    {
        $service = new JetinnoSignatureService;
        $data = '{"orderNo":"ORD-1"}';
        self::assertSame('BB7AE0BD041F0B86FF44DF6B6A1FDB54', $service->sign('jetinno-test', '1735689600', $data));
        self::assertTrue($service->isValid('jetinno-test', '1735689600', $data, 'BB7AE0BD041F0B86FF44DF6B6A1FDB54'));
        self::assertFalse($service->isValid('jetinno-test', '1735689600', $data, 'incorrect'));
    }
}

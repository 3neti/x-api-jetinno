<?php

declare(strict_types=1);

$loader = require getenv('X_API_TEST_AUTOLOAD') ?: __DIR__.'/../vendor/autoload.php';
if ($source = getenv('X_API_TEST_CORE_SOURCE')) {
    $loader->addPsr4('LBHurtado\\XApi\\', $source);
}
$loader->addPsr4('LBHurtado\\XApiJetinno\\', __DIR__.'/../src');

use Illuminate\Support\Facades\Http;
use LBHurtado\XApi\XApiServiceProvider;
use LBHurtado\XApiJetinno\Contracts\MachineSales;
use LBHurtado\XApiJetinno\JetinnoAuthorizationDelivery;
use LBHurtado\XApiJetinno\JetinnoServiceProvider;
use LBHurtado\XApiJetinno\JetinnoSignatureService;
use LBHurtado\XApiJetinno\QrCodePayload;
use LBHurtado\XApiJetinno\QrResult;
use Orchestra\Testbench\TestCase;

final class JetinnoRoutesTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [XApiServiceProvider::class, JetinnoServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('jetinno.enabled', true);
        $app['config']->set('jetinno.username', 'test');
        $app['config']->set('jetinno.api_key', 'test-key');
    }

    public function test_signed_qr_request_invokes_the_gateway(): void
    {
        $this->app->instance(MachineSales::class, new class implements MachineSales
        {
            public function issue(QrCodePayload $payload): QrResult
            {
                return new QrResult('qr-content');
            }

            public function recordDispensingResult(string $deviceNo, string $orderNo, bool $successful, array $payload): void {}

            public function requestRefundReview(string $deviceNo, string $orderNo, string $reason, array $payload): void {}
        });
        $data = json_encode(['deviceNo' => 'device', 'merchantNo' => 'merchant', 'productId' => 'coffee', 'productName' => 'Latte', 'orderNo' => 'order', 'orderAmount' => '10.00', 'notifyUrl' => 'https://jetinno.test/notify'], JSON_THROW_ON_ERROR);
        $time = (string) now()->timestamp;
        $signature = $this->app->make(JetinnoSignatureService::class);
        $response = $this->postJson('/jetinno/getQrCode', ['username' => 'test', 'time' => $time, 'data' => $data, 'sign' => $signature->sign('test', $time, $data)]);
        $response->assertOk()->assertJsonPath('returnCode', 'SUCCESS')->assertJsonPath('data.qrCode', 'qr-content');
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $this->app->instance(MachineSales::class, $this->createStub(MachineSales::class));
        $this->postJson('/jetinno/getQrCode', ['username' => 'test', 'time' => (string) now()->timestamp, 'data' => '{}', 'sign' => str_repeat('0', 32)])->assertOk()->assertJsonPath('returnCode', 'FAIL');
    }

    public function test_authorization_callback_is_signed_and_rejects_unapproved_hosts(): void
    {
        config()->set('jetinno.allowed_notify_hosts', ['jetinno.test']);
        config()->set('jetinno.authorization_status_field', 'status');
        config()->set('jetinno.authorization_success_value', 'PAYSUCCESS');
        Http::fake(['https://jetinno.test/notify' => Http::response([], 200)]);
        $delivery = $this->app->make(JetinnoAuthorizationDelivery::class);
        $delivery->deliver('device', 'order', ['jetinno_notify_url' => 'https://jetinno.test/notify']);
        Http::assertSent(function ($request): bool {
            $payload = $request->data();

            return $request->url() === 'https://jetinno.test/notify'
                && $this->app->make(JetinnoSignatureService::class)->isValid($payload['username'], $payload['time'], $payload['data'], $payload['sign']);
        });
        $this->expectException(DomainException::class);
        $delivery->deliver('device', 'order', ['jetinno_notify_url' => 'https://unapproved.example/notify']);
    }

    public function test_named_connection_uses_its_own_credentials_and_cannot_fall_back(): void
    {
        Http::fake(['https://account.test/notify' => Http::response([], 200)]);
        $delivery = $this->app->make(JetinnoAuthorizationDelivery::class);
        $connection = ['username' => 'named-user', 'api_key' => 'named-key', 'allowed_notify_hosts' => ['account.test']];
        $delivery->deliver('device', 'order', ['jetinno_notify_url' => 'https://account.test/notify'], $connection);
        Http::assertSent(function ($request): bool {
            $payload = $request->data();

            return $payload['username'] === 'named-user' && $payload['sign'] === $this->app->make(JetinnoSignatureService::class)->sign('named-user', $payload['time'], $payload['data'], 'named-key');
        });
        $this->expectException(DomainException::class);
        $delivery->deliver('device', 'order', ['jetinno_notify_url' => 'https://account.test/notify'], ['driver' => 'jetinno']);
    }

    public function test_a_previously_loaded_route_rejects_requests_after_disabling(): void
    {
        config()->set('jetinno.enabled', false);
        $this->postJson('/jetinno/getQrCode', [])->assertNotFound();
    }

    public function test_a_failure_response_is_not_accepted_as_delivered(): void
    {
        config()->set('jetinno.allowed_notify_hosts', ['jetinno.test']);
        config()->set('jetinno.authorization_status_field', 'status');
        config()->set('jetinno.authorization_success_value', 'PAYSUCCESS');
        Http::fake(['https://jetinno.test/notify' => Http::response(['returnCode' => 'FAIL'], 200)]);
        $this->expectException(DomainException::class);
        $this->app->make(JetinnoAuthorizationDelivery::class)->deliver('device', 'order', ['jetinno_notify_url' => 'https://jetinno.test/notify']);
    }
}

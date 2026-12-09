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
        $app['config']->set('jetinno.timezone', 'Asia/Manila');
    }

    private function envelope(array $data, array $fields): array
    {
        $time = now('Asia/Manila')->format('YmdHis');

        return ['username' => 'test', 'time' => $time, 'data' => $data, 'sign' => $this->app->make(JetinnoSignatureService::class)->sign('test', $time, $data, signedFields: $fields)];
    }

    public function test_documented_qr_request_uses_centavos_and_json_object(): void
    {
        $gateway = $this->createMock(MachineSales::class);
        $gateway->expects(self::once())->method('issue')->with(self::callback(fn (QrCodePayload $payload): bool => $payload->amountCentavos === 1000 && $payload->merchantNo === ''))->willReturn(new QrResult('fixture-qr'));
        $this->app->instance(MachineSales::class, $gateway);
        $data = ['deviceNo' => 'device', 'productId' => 'coffee', 'productName' => 'Latte', 'orderNo' => 'order', 'orderAmount' => '1000', 'notifyUrl' => 'https://jetinno.test/notify', 'payType' => '1001'];
        $fields = ['deviceNo', 'productId', 'productName', 'orderNo', 'orderAmount', 'notifyUrl'];
        $this->postJson('/jetinno/getQrCode', $this->envelope($data, $fields))->assertOk()->assertJsonPath('returnCode', 'SUCCESS')->assertJsonPath('data.qrCode', 'fixture-qr');
    }

    public function test_documented_dispense_result_is_finish_is_recorded(): void
    {
        $gateway = $this->createMock(MachineSales::class);
        $gateway->expects(self::once())->method('recordDispensingResult')->with('device', 'order', true, self::anything());
        $this->app->instance(MachineSales::class, $gateway);
        $data = ['deviceNo' => 'device', 'productId' => 'coffee', 'orderNo' => 'order', 'orderAmount' => '1000', 'isFinish' => 'SUCCESS'];
        $this->postJson('/jetinno/productdone', $this->envelope($data, array_keys($data)))->assertOk()->assertJsonPath('returnCode', 'SUCCESS');
    }

    public function test_confirmed_cloud_limit_accepts_175_but_rejects_176_characters(): void
    {
        config()->set('jetinno.max_qr_content_length', 175);
        $gateway = $this->createMock(MachineSales::class);
        $gateway->expects(self::exactly(2))->method('issue')->willReturnOnConsecutiveCalls(new QrResult(str_repeat('X', 175)), new QrResult(str_repeat('X', 176)));
        $this->app->instance(MachineSales::class, $gateway);
        $data = ['deviceNo' => 'device', 'productId' => 'coffee', 'productName' => 'Latte', 'orderNo' => 'order', 'orderAmount' => '1000', 'notifyUrl' => 'https://jetinno.test/notify'];
        $envelope = $this->envelope($data, array_keys($data));
        $this->postJson('/jetinno/getQrCode', $envelope)->assertOk()->assertJsonPath('returnCode', 'SUCCESS');
        $this->postJson('/jetinno/getQrCode', $envelope)->assertOk()->assertJsonPath('returnCode', 'FAIL');
    }

    public function test_unconfirmed_limit_is_rejected_before_issuing(): void
    {
        config()->set('jetinno.max_qr_content_length', 176);
        $gateway = $this->createMock(MachineSales::class);
        $gateway->expects(self::never())->method('issue');
        $this->app->instance(MachineSales::class, $gateway);
        $data = ['deviceNo' => 'device', 'productId' => 'coffee', 'productName' => 'Latte', 'orderNo' => 'order', 'orderAmount' => '1000', 'notifyUrl' => 'https://jetinno.test/notify'];
        $this->postJson('/jetinno/getQrCode', $this->envelope($data, array_keys($data)))->assertOk()->assertJsonPath('returnCode', 'FAIL');
    }

    public function test_default_limit_remains_128_characters(): void
    {
        $gateway = $this->createMock(MachineSales::class);
        $gateway->expects(self::once())->method('issue')->willReturn(new QrResult(str_repeat('X', 129)));
        $this->app->instance(MachineSales::class, $gateway);
        $data = ['deviceNo' => 'device', 'productId' => 'coffee', 'productName' => 'Latte', 'orderNo' => 'order', 'orderAmount' => '1000', 'notifyUrl' => 'https://jetinno.test/notify'];
        $this->postJson('/jetinno/getQrCode', $this->envelope($data, array_keys($data)))->assertOk()->assertJsonPath('returnCode', 'FAIL');
    }

    public function test_refund_review_does_not_claim_that_a_refund_succeeded(): void
    {
        $gateway = $this->createMock(MachineSales::class);
        $gateway->expects(self::once())->method('requestRefundReview');
        $this->app->instance(MachineSales::class, $gateway);
        $data = ['deviceNo' => 'device', 'orderNo' => 'order', 'refundAmount' => '1000'];
        $this->postJson('/jetinno/refund', $this->envelope($data, array_keys($data)))->assertOk()->assertJsonPath('returnCode', 'FAIL');
    }

    public function test_invalid_signature_is_rejected(): void
    {
        $this->app->instance(MachineSales::class, $this->createStub(MachineSales::class));
        $this->postJson('/jetinno/getQrCode', ['username' => 'test', 'time' => now('Asia/Manila')->format('YmdHis'), 'data' => ['deviceNo' => 'd'], 'sign' => str_repeat('0', 32)])->assertOk()->assertJsonPath('returnCode', 'FAIL');
    }

    public function test_authorization_uses_documented_fields_and_requires_success_acknowledgement(): void
    {
        Http::fake(['https://jetinno.test/notify' => Http::sequence()->push(['returnCode' => 'SUCCESS', 'msg' => 'OK'], 200)->push([], 200)]);
        $connection = ['username' => 'named-user', 'api_key' => 'named-key', 'allowed_notify_hosts' => ['jetinno.test']];
        $delivery = $this->app->make(JetinnoAuthorizationDelivery::class);
        $delivery->deliver('device', 'order', ['jetinno_notify_url' => 'https://jetinno.test/notify', 'x_api_amount_minor' => 1000], $connection);
        Http::assertSent(function ($request): bool {
            $payload = $request->data();

            return $payload['username'] === 'named-user' && strlen($payload['time']) === 14
                && $payload['data']['orderAmount'] === '1000' && $payload['data']['payStatus'] === 'PAYSUCCESS' && $payload['data']['payType'] === '1001'
                && $payload['sign'] === $this->app->make(JetinnoSignatureService::class)->sign('named-user', $payload['time'], $payload['data'], 'named-key');
        });
        $this->expectException(DomainException::class);
        $delivery->deliver('device', 'order', ['jetinno_notify_url' => 'https://jetinno.test/notify', 'x_api_amount_minor' => 1000], $connection);
    }

    public function test_a_previously_loaded_route_rejects_requests_after_disabling(): void
    {
        config()->set('jetinno.enabled', false);
        $this->postJson('/jetinno/getQrCode', [])->assertNotFound();
    }
}

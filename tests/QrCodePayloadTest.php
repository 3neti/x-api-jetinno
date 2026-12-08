<?php

declare(strict_types=1);

$loader = require getenv('X_API_TEST_AUTOLOAD') ?: __DIR__.'/../vendor/autoload.php';
$loader->addPsr4('LBHurtado\\XApiJetinno\\', __DIR__.'/../src');

use Illuminate\Validation\ValidationException;
use LBHurtado\XApiJetinno\QrCodePayload;
use Orchestra\Testbench\TestCase;

final class QrCodePayloadTest extends TestCase
{
    private function payload(mixed $amount): array
    {
        return ['deviceNo' => 'D', 'merchantNo' => 'M', 'productId' => 'P', 'productName' => 'Latte', 'orderNo' => 'O', 'orderAmount' => $amount, 'notifyUrl' => 'https://jetinno.test/notify'];
    }

    public function test_integer_centavos_are_preserved(): void
    {
        self::assertSame(1001, QrCodePayload::fromArray($this->payload('1001'))->amountCentavos);
    }

    public function test_decimal_amount_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        QrCodePayload::fromArray($this->payload('10.01'));
    }

    public function test_amount_must_not_exceed_the_integer_range(): void
    {
        $this->expectException(ValidationException::class);
        QrCodePayload::fromArray($this->payload('999999999999999999999999'));
    }

    public function test_documented_order_number_format_is_enforced(): void
    {
        $payload = $this->payload('1000');
        $payload['orderNo'] = 'order-1';
        $this->expectException(ValidationException::class);
        QrCodePayload::fromArray($payload);
    }

    public function test_documented_product_number_length_is_enforced(): void
    {
        $payload = $this->payload('1000');
        $payload['productId'] = '123456789';
        $this->expectException(ValidationException::class);
        QrCodePayload::fromArray($payload);
    }
}

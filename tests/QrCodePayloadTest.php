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

    public function test_exact_decimal_amount_is_converted_to_minor_units(): void
    {
        self::assertSame(1001, QrCodePayload::fromArray($this->payload('10.01'))->amountCentavos);
    }

    public function test_excess_precision_is_not_rounded_into_a_valid_payment(): void
    {
        $this->expectException(ValidationException::class);
        QrCodePayload::fromArray($this->payload('10.001'));
    }

    public function test_amount_must_not_exceed_the_integer_range(): void
    {
        $this->expectException(ValidationException::class);
        QrCodePayload::fromArray($this->payload('999999999999999999999999.00'));
    }
}

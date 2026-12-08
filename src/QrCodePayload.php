<?php

namespace LBHurtado\XApiJetinno;

use Illuminate\Validation\ValidationException;

readonly class QrCodePayload
{
    /**
     * @param  array<string, mixed>  $data
     */
    private function __construct(
        public string $deviceNo,
        public string $merchantNo,
        public string $productId,
        public string $productName,
        public string $orderNo,
        public int $amountCentavos,
        public string $notifyUrl,
        public ?string $payType,
        public ?string $attach,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $amount = $data['orderAmount'] ?? null;
        if ((! is_string($amount) && ! is_int($amount)) || preg_match('/^[0-9]+$/D', (string) $amount) !== 1) {
            throw ValidationException::withMessages(['data.orderAmount' => 'The order amount must be an integer number of centavos.']);
        }
        $minor = ltrim((string) $amount, '0');
        $limit = (string) PHP_INT_MAX;
        if ($minor === '' || strlen($minor) > strlen($limit) || (strlen($minor) === strlen($limit) && strcmp($minor, $limit) > 0)) {
            throw ValidationException::withMessages(['data.orderAmount' => 'The order amount is outside the supported range.']);
        }
        $amountCentavos = (int) $minor;

        foreach (['deviceNo', 'productId', 'productName', 'orderNo', 'notifyUrl'] as $field) {
            if (! isset($data[$field]) || ! is_string($data[$field]) || $data[$field] === '') {
                throw ValidationException::withMessages(["data.$field" => 'This field is required.']);
            }
        }

        foreach (['deviceNo' => 32, 'productId' => 8, 'productName' => 64, 'orderNo' => 32, 'notifyUrl' => 64] as $field => $maximum) {
            if (mb_strlen($data[$field]) > $maximum) {
                throw ValidationException::withMessages(["data.$field" => 'This field exceeds the Jetinno length limit.']);
            }
        }
        if (preg_match('/^[a-zA-Z0-9]+$/D', $data['orderNo']) !== 1) {
            throw ValidationException::withMessages(['data.orderNo' => 'The order number must contain only letters and numbers.']);
        }

        return new self(
            $data['deviceNo'],
            isset($data['merchantNo']) && is_string($data['merchantNo']) ? $data['merchantNo'] : '',
            $data['productId'],
            $data['productName'],
            $data['orderNo'],
            $amountCentavos,
            $data['notifyUrl'],
            isset($data['payType']) ? (string) $data['payType'] : null,
            isset($data['attach']) ? (string) $data['attach'] : null,
        );
    }
}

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

        if (! is_string($amount) && ! is_int($amount) && ! is_float($amount)) {
            throw ValidationException::withMessages(['data.orderAmount' => 'The order amount must be numeric.']);
        }

        $amountCentavos = (int) round(((float) $amount) * 100);

        if ($amountCentavos <= 0 || number_format($amountCentavos / 100, 2, '.', '') !== number_format((float) $amount, 2, '.', '')) {
            throw ValidationException::withMessages(['data.orderAmount' => 'The order amount must have at most two decimal places.']);
        }

        foreach (['deviceNo', 'merchantNo', 'productId', 'productName', 'orderNo', 'notifyUrl'] as $field) {
            if (! isset($data[$field]) || ! is_string($data[$field]) || $data[$field] === '') {
                throw ValidationException::withMessages(["data.$field" => 'This field is required.']);
            }
        }

        return new self(
            $data['deviceNo'],
            $data['merchantNo'],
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

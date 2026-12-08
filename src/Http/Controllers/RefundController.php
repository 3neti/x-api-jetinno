<?php

namespace LBHurtado\XApiJetinno\Http\Controllers;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use LBHurtado\XApiJetinno\Contracts\MachineSales;
use LBHurtado\XApiJetinno\Http\Requests\RefundRequest;
use LBHurtado\XApiJetinno\JetinnoResponseFactory;
use LBHurtado\XApiJetinno\JetinnoSignatureService;

class RefundController extends Controller
{
    public function __invoke(RefundRequest $request, JetinnoSignatureService $signature, JetinnoResponseFactory $response, MachineSales $machineSales): JsonResponse
    {
        $envelope = $request->validated();

        if (! $signature->verifiesEnvelope($envelope, ['deviceNo', 'orderNo', 'refundAmount'])) {
            return $response->failure('Invalid or expired Jetinno request.');
        }

        try {
            /** @var array<string, mixed> $data */
            $data = $envelope['data'];
            $amount = $this->requiredString($data, 'refundAmount');
            if (! ctype_digit($amount) || (int) $amount <= 0) {
                throw new DomainException('The refund amount must be positive centavos.');
            }
            $machineSales->requestRefundReview(
                $this->requiredString($data, 'deviceNo'),
                $this->requiredString($data, 'orderNo'),
                'machine_refund_requested',
                $data,
            );

            return $response->failure('Refund review pending.');
        } catch (\Throwable $exception) {
            if (! $exception instanceof DomainException) {
                report($exception);
            }

            return $response->failure($exception instanceof DomainException ? $exception->getMessage() : 'Unable to request refund review.');
        }
    }

    /** @param array<string, mixed> $data */
    private function requiredString(array $data, string $field): string
    {
        if (! isset($data[$field]) || ! is_string($data[$field]) || trim($data[$field]) === '') {
            throw new DomainException("The $field field is required.");
        }

        return $data[$field];
    }
}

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

        if (! $signature->verifiesEnvelope($envelope)) {
            return $response->failure('Invalid or expired Jetinno request.');
        }

        try {
            /** @var array<string, mixed> $data */
            $data = json_decode($envelope['data'], true, flags: JSON_THROW_ON_ERROR);
            $machineSales->requestRefundReview(
                $this->requiredString($data, 'deviceNo'),
                $this->requiredString($data, 'orderNo'),
                $this->requiredString($data, 'reason'),
                $data,
            );

            return $response->success('Refund review requested.');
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

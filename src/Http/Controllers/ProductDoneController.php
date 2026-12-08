<?php

namespace LBHurtado\XApiJetinno\Http\Controllers;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use LBHurtado\XApiJetinno\Contracts\MachineSales;
use LBHurtado\XApiJetinno\Http\Requests\ProductDoneRequest;
use LBHurtado\XApiJetinno\JetinnoResponseFactory;
use LBHurtado\XApiJetinno\JetinnoSignatureService;

class ProductDoneController extends Controller
{
    public function __invoke(ProductDoneRequest $request, JetinnoSignatureService $signature, JetinnoResponseFactory $response, MachineSales $machineSales): JsonResponse
    {
        $envelope = $request->validated();

        if (! $signature->verifiesEnvelope($envelope)) {
            return $response->failure('Invalid or expired Jetinno request.');
        }

        try {
            /** @var array<string, mixed> $data */
            $data = json_decode($envelope['data'], true, flags: JSON_THROW_ON_ERROR);
            $deviceNo = $this->requiredString($data, 'deviceNo');
            $orderNo = $this->requiredString($data, 'orderNo');
            $result = strtoupper($this->requiredString($data, 'result'));

            if (! in_array($result, ['SUCCESS', 'ERROR'], true)) {
                throw new DomainException('The dispensing result must be SUCCESS or ERROR.');
            }

            $machineSales->recordDispensingResult($deviceNo, $orderNo, $result === 'SUCCESS', $data);

            return $response->success('OK');
        } catch (\Throwable $exception) {
            if (! $exception instanceof DomainException) {
                report($exception);
            }

            return $response->failure($exception instanceof DomainException ? $exception->getMessage() : 'Unable to record dispensing result.');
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

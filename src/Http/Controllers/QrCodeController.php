<?php

namespace LBHurtado\XApiJetinno\Http\Controllers;

use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;
use LBHurtado\XApiJetinno\Contracts\MachineSales;
use LBHurtado\XApiJetinno\Http\Requests\QrCodeRequest;
use LBHurtado\XApiJetinno\JetinnoResponseFactory;
use LBHurtado\XApiJetinno\JetinnoSignatureService;
use LBHurtado\XApiJetinno\QrCodePayload;

class QrCodeController extends Controller
{
    public function __invoke(QrCodeRequest $request, JetinnoSignatureService $signature, JetinnoResponseFactory $response, MachineSales $machineSales): JsonResponse
    {
        $envelope = $request->validated();

        if (! $signature->verifiesEnvelope($envelope, ['deviceNo', 'productId', 'productName', 'orderNo', 'orderAmount', 'notifyUrl'])) {
            return $response->failure('Invalid or expired Jetinno request.');
        }

        try {
            $maximumLength = (int) config('jetinno.max_qr_content_length', 128);
            if ($maximumLength < 1 || $maximumLength > 175) {
                throw new DomainException('The configured QR length exceeds the confirmed channel limit.');
            }
            /** @var array<string, mixed> $data */
            $data = $envelope['data'];
            $issued = $machineSales->issue(QrCodePayload::fromArray($data));

            if (mb_strlen($issued->qrContent) > $maximumLength) {
                throw new DomainException('The provider QR content exceeds the machine channel limit.');
            }

            return $response->success('OK', [
                'deviceNo' => $data['deviceNo'],
                'orderNo' => $data['orderNo'],
                'qrCode' => $issued->qrContent,
            ]);
        } catch (\Throwable $exception) {
            if (! $exception instanceof DomainException && ! $exception instanceof ValidationException) {
                report($exception);
            }

            return $response->failure($exception instanceof DomainException || $exception instanceof ValidationException
                ? $exception->getMessage()
                : 'Unable to issue QR code.');
        }
    }
}

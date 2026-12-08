<?php

namespace LBHurtado\XApiJetinno;

use Illuminate\Http\JsonResponse;

final readonly class JetinnoResponseFactory
{
    public function __construct(private JetinnoSignatureService $signature) {}

    /** @param array<string, mixed> $data */
    public function success(string $message, array $data = []): JsonResponse
    {
        return $this->make('SUCCESS', $message, $data);
    }

    public function failure(string $message): JsonResponse
    {
        return $this->make('FAIL', $message, []);
    }

    /** @param array<string, mixed> $data */
    private function make(string $returnCode, string $message, array $data): JsonResponse
    {
        $time = (string) now()->timestamp;
        $encodedData = json_encode($data, JSON_THROW_ON_ERROR);

        return response()->json([
            'returnCode' => $returnCode,
            'msg' => $message,
            'time' => $time,
            'data' => $data,
            'sign' => $this->signature->sign((string) config('jetinno.username'), $time, $encodedData),
        ]);
    }
}

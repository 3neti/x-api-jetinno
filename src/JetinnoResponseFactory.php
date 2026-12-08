<?php

declare(strict_types=1);

namespace LBHurtado\XApiJetinno;

use Illuminate\Http\JsonResponse;

final class JetinnoResponseFactory
{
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
        return response()->json([
            'returnCode' => $returnCode,
            'msg' => $message,
            'time' => now((string) config('jetinno.timezone', 'Asia/Manila'))->format('YmdHis'),
            'data' => $data,
        ]);
    }
}

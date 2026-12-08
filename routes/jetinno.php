<?php

use Illuminate\Support\Facades\Route;
use LBHurtado\XApiJetinno\Http\Controllers\ProductDoneController;
use LBHurtado\XApiJetinno\Http\Controllers\QrCodeController;
use LBHurtado\XApiJetinno\Http\Controllers\RefundController;
use LBHurtado\XApiJetinno\Http\Middleware\EnsureJetinnoEnabled;

Route::middleware(EnsureJetinnoEnabled::class)->prefix('jetinno')->group(function (): void {
    Route::post('getQrCode', QrCodeController::class)->name('jetinno.qr-code');
    Route::post('productdone', ProductDoneController::class)->name('jetinno.product-done');
    Route::post('refund', RefundController::class)->name('jetinno.refund');
});

<?php

use App\Http\Controllers\Api\V1\ClaimController;
use App\Http\Controllers\Api\V1\ReceiptController;
use App\Http\Controllers\Api\V1\TokenController;
use App\Http\Controllers\Api\V1\WarrantyController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('tokens', [TokenController::class, 'store'])->middleware('throttle:tokens')->name('tokens.store');

    Route::middleware(['auth:sanctum', 'verified', 'throttle:api'])->group(function () {
        Route::delete('tokens/current', [TokenController::class, 'destroy'])->name('tokens.destroy');

        Route::post('receipts', [ReceiptController::class, 'store'])->middleware('throttle:uploads')->name('receipts.store');
        Route::apiResource('receipts', ReceiptController::class)->except('store');

        Route::apiResource('warranties', WarrantyController::class)->only(['index', 'show']);
        Route::post('warranties/{warranty}/claims', [ClaimController::class, 'store'])->name('claims.store');
        Route::apiResource('claims', ClaimController::class)->only(['index', 'show', 'update']);
    });
});

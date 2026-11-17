<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Fees\Infrastructure\Http\Fees\CreateFeeController;
use ValorePay\Fees\Infrastructure\Http\Fees\DeactivateFeeController;
use ValorePay\Fees\Infrastructure\Http\Fees\ListCustomerFeesController;
use ValorePay\Fees\Infrastructure\Http\Fees\ListFeesController;
use ValorePay\Fees\Infrastructure\Http\Fees\ReactivateFeeController;
use ValorePay\Fees\Infrastructure\Http\Fees\ShowFeeController;
use ValorePay\Fees\Infrastructure\Http\Fees\UpdateFeeController;

Route::prefix('admin')->middleware(['auth:admin', 'abilities:admin'])->group(function (): void {
    Route::get('customers/{customer}/fees', ListCustomerFeesController::class)->whereUuid('customer');
    Route::get('fees', ListFeesController::class);
    Route::post('fees', CreateFeeController::class);
    Route::get('fees/{id}', ShowFeeController::class)->whereUuid('id');
    Route::patch('fees/{id}', UpdateFeeController::class)->whereUuid('id');
    Route::post('fees/{id}/deactivate', DeactivateFeeController::class)->whereUuid('id');
    Route::post('fees/{id}/reactivate', ReactivateFeeController::class)->whereUuid('id');
});

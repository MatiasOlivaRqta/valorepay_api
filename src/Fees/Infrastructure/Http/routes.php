<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Fees\Infrastructure\Http\Fees\CreateFeeController;
use ValorePay\Fees\Infrastructure\Http\Fees\ListFeesController;

Route::prefix('admin')->middleware(['auth:admin', 'abilities:admin'])->group(function (): void {
    Route::get('fees', ListFeesController::class);
    Route::post('fees', CreateFeeController::class);
});

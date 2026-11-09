<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Fees\Infrastructure\Http\Fees\CreateFeeController;

Route::prefix('admin')->middleware(['auth:admin', 'abilities:admin'])->group(fn () => Route::post('fees', CreateFeeController::class));

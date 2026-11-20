<?php

declare(strict_types=1);

use App\Http\Middleware\TokenFromCookie;
use Illuminate\Support\Facades\Route;
use ValorePay\Payments\Infrastructure\Http\Transfers\SendTransferController;

Route::prefix('client')->middleware([TokenFromCookie::class, 'auth:client', 'abilities:client'])->group(function (): void {
    Route::post('transfers', SendTransferController::class)->middleware('throttle:10,1');
});

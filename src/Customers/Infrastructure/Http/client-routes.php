<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Customers\Infrastructure\Http\Auth\GetCurrentClientController;
use ValorePay\Customers\Infrastructure\Http\Auth\LogInController;
use ValorePay\Customers\Infrastructure\Http\TwoFactor\ConfirmTwoFactorLinkingController;
use ValorePay\Customers\Infrastructure\Http\TwoFactor\StartTwoFactorLinkingController;

Route::post('auth/login', LogInController::class);

Route::middleware(['auth:client', 'abilities:two-factor'])->group(function (): void {
    Route::post('two-factor', StartTwoFactorLinkingController::class);
    Route::post('two-factor/confirm', ConfirmTwoFactorLinkingController::class)
        ->middleware('throttle:client-two-factor');
});

Route::middleware(['auth:client', 'abilities:client'])->group(function (): void {
    Route::get('me', GetCurrentClientController::class);
});

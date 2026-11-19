<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Customers\Infrastructure\Http\Auth\GetCurrentClientController;
use ValorePay\Customers\Infrastructure\Http\Auth\LogInController;
use ValorePay\Customers\Infrastructure\Http\Auth\LogOutController;
use ValorePay\Customers\Infrastructure\Http\TwoFactor\ConfirmTwoFactorLinkingController;
use ValorePay\Customers\Infrastructure\Http\TwoFactor\StartTwoFactorLinkingController;
use ValorePay\Customers\Infrastructure\Http\TwoFactor\VerifyTwoFactorChallengeController;

Route::post('auth/login', LogInController::class);

Route::middleware(['auth:client', 'abilities:two-factor'])->group(function (): void {
    Route::post('auth/two-factor', VerifyTwoFactorChallengeController::class);
    Route::post('two-factor', StartTwoFactorLinkingController::class);
    Route::post('two-factor/confirm', ConfirmTwoFactorLinkingController::class)
        ->middleware('throttle:client-two-factor');
});

Route::middleware(['auth:client', 'abilities:client'])->group(function (): void {
    Route::post('auth/logout', LogOutController::class);
    Route::get('me', GetCurrentClientController::class);
});

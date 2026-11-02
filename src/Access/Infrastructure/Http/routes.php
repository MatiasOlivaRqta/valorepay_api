<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Access\Infrastructure\Http\Admin\GetCurrentAdminController;
use ValorePay\Access\Infrastructure\Http\Auth\LogInController;
use ValorePay\Access\Infrastructure\Http\Auth\LogOutController;
use ValorePay\Access\Infrastructure\Http\TwoFactor\ConfirmTwoFactorLinkingController;
use ValorePay\Access\Infrastructure\Http\TwoFactor\StartTwoFactorLinkingController;
use ValorePay\Access\Infrastructure\Http\TwoFactor\VerifyTwoFactorChallengeController;

Route::post('auth/login', LogInController::class);

Route::middleware(['auth:admin', 'abilities:admin'])->group(function (): void {
    Route::post('auth/logout', LogOutController::class);
    Route::get('me', GetCurrentAdminController::class);
});

Route::middleware(['auth:admin', 'abilities:two-factor'])->group(function (): void {
    Route::post('auth/two-factor', VerifyTwoFactorChallengeController::class);
    Route::post('two-factor', StartTwoFactorLinkingController::class);
    Route::post('two-factor/confirm', ConfirmTwoFactorLinkingController::class);
});

<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Access\Infrastructure\Http\GetCurrentAdminController;
use ValorePay\Access\Infrastructure\Http\LogInController;
use ValorePay\Access\Infrastructure\Http\LogOutController;
use ValorePay\Access\Infrastructure\Http\StartTwoFactorLinkingController;

Route::post('auth/login', LogInController::class);

Route::middleware(['auth:admin', 'abilities:admin'])->group(function (): void {
    Route::post('auth/logout', LogOutController::class);
    Route::get('me', GetCurrentAdminController::class);
    Route::post('two-factor', StartTwoFactorLinkingController::class);
});

<?php

declare(strict_types=1);

use App\Http\Middleware\TokenFromCookie;
use Illuminate\Support\Facades\Route;
use ValorePay\Accounts\Infrastructure\Http\Cvus\ChangeCvuAliasController;
use ValorePay\Accounts\Infrastructure\Http\Cvus\CloseCvuController;
use ValorePay\Accounts\Infrastructure\Http\Cvus\DeactivateCvuController;
use ValorePay\Accounts\Infrastructure\Http\Cvus\ListCustomerCvusController;
use ValorePay\Accounts\Infrastructure\Http\Cvus\ListOwnCvusController;
use ValorePay\Accounts\Infrastructure\Http\Cvus\OpenCustomerCvuController;
use ValorePay\Accounts\Infrastructure\Http\Cvus\ReactivateCvuController;

Route::prefix('admin')->middleware(['auth:admin', 'abilities:admin'])->group(function (): void {
    Route::get('customers/{customer}/cvus', ListCustomerCvusController::class)->whereUuid('customer');
    Route::post('customers/{customer}/cvus', OpenCustomerCvuController::class)->whereUuid('customer');
    Route::put('customers/{customer}/cvus/{cvu}/alias', ChangeCvuAliasController::class)->whereUuid(['customer', 'cvu']);
    Route::post('customers/{customer}/cvus/{cvu}/deactivate', DeactivateCvuController::class)->whereUuid(['customer', 'cvu']);
    Route::post('customers/{customer}/cvus/{cvu}/reactivate', ReactivateCvuController::class)->whereUuid(['customer', 'cvu']);
    Route::post('customers/{customer}/cvus/{cvu}/close', CloseCvuController::class)->whereUuid(['customer', 'cvu']);
});

Route::prefix('client')->middleware([TokenFromCookie::class, 'auth:client', 'abilities:client'])->group(function (): void {
    Route::get('cvus', ListOwnCvusController::class);
});

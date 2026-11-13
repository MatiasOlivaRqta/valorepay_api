<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Accounts\Infrastructure\Http\Cvus\ChangeCvuAliasController;
use ValorePay\Accounts\Infrastructure\Http\Cvus\ListCustomerCvusController;
use ValorePay\Accounts\Infrastructure\Http\Cvus\OpenCustomerCvuController;

Route::prefix('admin')->middleware(['auth:admin', 'abilities:admin'])->group(function (): void {
    Route::get('customers/{customer}/cvus', ListCustomerCvusController::class)->whereUuid('customer');
    Route::post('customers/{customer}/cvus', OpenCustomerCvuController::class)->whereUuid('customer');
    Route::put('customers/{customer}/cvus/{cvu}/alias', ChangeCvuAliasController::class)->whereUuid(['customer', 'cvu']);
});

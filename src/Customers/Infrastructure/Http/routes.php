<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Customers\Infrastructure\Http\Customers\CreateCustomerController;
use ValorePay\Customers\Infrastructure\Http\Customers\ListCustomersController;
use ValorePay\Customers\Infrastructure\Http\Customers\ResendVerificationEmailController;
use ValorePay\Customers\Infrastructure\Http\Webhooks\DiditWebhookController;

Route::post('webhooks/didit', DiditWebhookController::class);

Route::prefix('admin')->middleware(['auth:admin', 'abilities:admin'])->group(function (): void {
    Route::get('customers', ListCustomersController::class);

    Route::post('customers', CreateCustomerController::class);

    Route::post('customers/{customer}/verification-email', ResendVerificationEmailController::class)
        ->whereUuid('customer');
});

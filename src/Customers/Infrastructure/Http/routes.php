<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Customers\Infrastructure\Http\Customers\CreateCustomerController;
use ValorePay\Customers\Infrastructure\Http\Customers\DeactivateCustomerController;
use ValorePay\Customers\Infrastructure\Http\Customers\ListCustomersController;
use ValorePay\Customers\Infrastructure\Http\Customers\ReactivateCustomerController;
use ValorePay\Customers\Infrastructure\Http\Customers\ResendVerificationEmailController;
use ValorePay\Customers\Infrastructure\Http\Customers\ShowCustomerController;
use ValorePay\Customers\Infrastructure\Http\Customers\UpdateCustomerController;
use ValorePay\Customers\Infrastructure\Http\Email\ConfirmEmailController;
use ValorePay\Customers\Infrastructure\Http\Password\CreatePasswordController;
use ValorePay\Customers\Infrastructure\Http\Password\RequestPasswordLinkController;
use ValorePay\Customers\Infrastructure\Http\Webhooks\DiditWebhookController;

Route::post('webhooks/didit', DiditWebhookController::class);

Route::prefix('client')->group(function (): void {
    Route::post('email/confirm', ConfirmEmailController::class)->middleware('throttle:email-confirmation');
    Route::post('password', CreatePasswordController::class);
    Route::post('password/link', RequestPasswordLinkController::class)->middleware('throttle:password-link');
});

Route::prefix('admin')->middleware(['auth:admin', 'abilities:admin'])->group(function (): void {
    Route::get('customers', ListCustomersController::class);

    Route::get('customers/{customer}', ShowCustomerController::class)->whereUuid('customer');

    Route::post('customers', CreateCustomerController::class);

    Route::delete('customers/{customer}', DeactivateCustomerController::class)->whereUuid('customer');

    Route::patch('customers/{customer}', UpdateCustomerController::class)->whereUuid('customer');

    Route::patch('customers/{customer}/reactivate', ReactivateCustomerController::class)->whereUuid('customer');

    Route::post('customers/{customer}/verification-email', ResendVerificationEmailController::class)
        ->whereUuid('customer');
});

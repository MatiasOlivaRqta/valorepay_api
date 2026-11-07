<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Customers\Infrastructure\Http\Customers\CreateCustomerController;
use ValorePay\Customers\Infrastructure\Http\Customers\ListCustomersController;
use ValorePay\Customers\Infrastructure\Http\Customers\ResendVerificationEmailController;

Route::get('customers', ListCustomersController::class)
    ->middleware(['auth:admin', 'abilities:admin']);

Route::post('customers', CreateCustomerController::class)
    ->middleware(['auth:admin', 'abilities:admin']);

Route::post('customers/{customer}/verification-email', ResendVerificationEmailController::class)
    ->whereUuid('customer')
    ->middleware(['auth:admin', 'abilities:admin']);

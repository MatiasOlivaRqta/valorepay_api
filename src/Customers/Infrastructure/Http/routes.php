<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Customers\Infrastructure\Http\Customers\CreateCustomerController;
use ValorePay\Customers\Infrastructure\Http\Customers\ListCustomersController;

Route::get('customers', ListCustomersController::class)
    ->middleware(['auth:admin', 'abilities:admin']);

Route::post('customers', CreateCustomerController::class)
    ->middleware(['auth:admin', 'abilities:admin']);

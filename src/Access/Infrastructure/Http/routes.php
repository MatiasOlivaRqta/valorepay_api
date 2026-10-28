<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Access\Infrastructure\Http\GetCurrentAdminController;
use ValorePay\Access\Infrastructure\Http\LogInController;

Route::post('auth/login', LogInController::class);
Route::get('me', GetCurrentAdminController::class)->middleware('auth:admin');

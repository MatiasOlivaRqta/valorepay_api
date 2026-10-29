<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use ValorePay\Access\Infrastructure\Http\GetCurrentAdminController;
use ValorePay\Access\Infrastructure\Http\LogInController;
use ValorePay\Access\Infrastructure\Http\LogOutController;

Route::post('auth/login', LogInController::class);
Route::post('auth/logout', LogOutController::class)->middleware('auth:admin');
Route::get('me', GetCurrentAdminController::class)->middleware('auth:admin');

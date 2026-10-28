<?php

use App\Http\ErrorCode;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use ValorePay\Access\Application\LogIn\InvalidCredentials;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (InvalidCredentials $exception): JsonResponse {
            return new JsonResponse([
                'message' => 'Invalid credentials.',
                'data' => null,
                'code' => ErrorCode::InvalidCredentials->value,
            ], 401);
        });
    })->create();

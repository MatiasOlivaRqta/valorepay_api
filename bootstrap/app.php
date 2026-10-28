<?php

declare(strict_types=1);

use App\Http\ErrorCode;
use App\Http\Middleware\AssignRequestId;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use ValorePay\Access\Application\GetCurrentAdmin\AdminNotFound;
use ValorePay\Access\Application\LogIn\InvalidCredentials;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(AssignRequestId::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (ValidationException $exception): JsonResponse {
            return new JsonResponse([
                'message' => 'The given data was invalid.',
                'data' => null,
                'errors' => $exception->errors(),
                'code' => ErrorCode::ValidationError->value,
            ], 422);
        });

        $exceptions->render(function (InvalidCredentials $exception): JsonResponse {
            return new JsonResponse([
                'message' => 'Invalid credentials.',
                'data' => null,
                'code' => ErrorCode::InvalidCredentials->value,
            ], 401);
        });

        $exceptions->render(function (AuthenticationException|AdminNotFound $exception): JsonResponse {
            return new JsonResponse([
                'message' => 'Unauthenticated.',
                'data' => null,
                'code' => ErrorCode::Unauthenticated->value,
            ], 401);
        });
    })->create();

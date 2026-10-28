<?php

declare(strict_types=1);

use App\Http\ErrorCode;
use App\Http\Middleware\AssignRequestId;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Psr\Log\LogLevel;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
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
        $exceptions->level(InvalidCredentials::class, LogLevel::INFO);
        $exceptions->level(AdminNotFound::class, LogLevel::INFO);

        $exceptions->context(function (Throwable $exception): array {
            $guard = auth('admin');

            return [
                'route' => request()->route()?->uri(),
                'guard' => $guard->hasUser() ? 'admin' : null,
                'user_id' => $guard->hasUser() ? $guard->id() : null,
                'code' => match (true) {
                    $exception instanceof InvalidCredentials => ErrorCode::InvalidCredentials->value,
                    $exception instanceof AdminNotFound => ErrorCode::Unauthenticated->value,
                    default => null,
                },
            ];
        });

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

        $exceptions->render(function (Throwable $exception, Request $request): ?JsonResponse {
            if (! $request->is('api/*') || $exception instanceof HttpExceptionInterface) {
                return null;
            }

            return new JsonResponse([
                'message' => 'Internal server error.',
                'data' => null,
                'code' => ErrorCode::InternalError->value,
            ], 500);
        });
    })->create();

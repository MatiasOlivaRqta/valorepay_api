<?php

declare(strict_types=1);

use App\Http\ErrorCode;
use App\Http\ErrorMap;
use App\Http\Middleware\AssignRequestId;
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
use ValorePay\Access\Application\LogIn\TooManyLogInAttempts;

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
        $exceptions->level(TooManyLogInAttempts::class, LogLevel::INFO);
        $exceptions->level(AdminNotFound::class, LogLevel::INFO);

        $exceptions->context(function (Throwable $exception): array {
            $guard = auth('admin');

            return [
                'route' => request()->route()?->uri(),
                'guard' => $guard->hasUser() ? 'admin' : null,
                'user_id' => $guard->hasUser() ? $guard->id() : null,
                'code' => ErrorMap::find($exception::class)['code']->value ?? null,
            ];
        });

        $exceptions->render(function (Throwable $exception, Request $request): ?JsonResponse {
            $error = ErrorMap::find($exception::class);

            if ($error !== null) {
                return new JsonResponse([
                    'message' => $error['message'],
                    'data' => null,
                    ...($exception instanceof ValidationException ? ['errors' => $exception->errors()] : []),
                    'code' => $error['code']->value,
                ], $error['status']);
            }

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

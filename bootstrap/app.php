<?php

declare(strict_types=1);

use App\Http\ErrorCode;
use App\Http\ErrorMap;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\TrustProxyBySecret;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Psr\Log\LogLevel;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use ValorePay\Access\Application\Admin\GetCurrentAdmin\AdminNotFound;
use ValorePay\Access\Application\Auth\LogIn\InvalidCredentials;
use ValorePay\Access\Application\Auth\LogIn\TooManyLogInAttempts;
use ValorePay\Access\Application\TwoFactor\InvalidTwoFactorCode;
use ValorePay\Access\Application\TwoFactor\VerifyTwoFactorChallenge\TooManyTwoFactorAttempts;
use ValorePay\Access\Domain\Admin\TwoFactorAlreadyEnabled;
use ValorePay\Access\Domain\Admin\TwoFactorNotEnabled;
use ValorePay\Access\Domain\Admin\TwoFactorNotStarted;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->replace(TrustProxies::class, TrustProxyBySecret::class);
        $middleware->append(AssignRequestId::class);
        $middleware->alias(['abilities' => CheckAbilities::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->stopIgnoring(AuthorizationException::class);
        $exceptions->level(InvalidCredentials::class, LogLevel::INFO);
        $exceptions->level(InvalidTwoFactorCode::class, LogLevel::INFO);
        $exceptions->level(TwoFactorAlreadyEnabled::class, LogLevel::INFO);
        $exceptions->level(TwoFactorNotEnabled::class, LogLevel::INFO);
        $exceptions->level(TwoFactorNotStarted::class, LogLevel::INFO);
        $exceptions->level(TooManyLogInAttempts::class, LogLevel::INFO);
        $exceptions->level(TooManyTwoFactorAttempts::class, LogLevel::INFO);
        $exceptions->level(AdminNotFound::class, LogLevel::INFO);
        $exceptions->level(MissingAbilityException::class, LogLevel::INFO);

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

            // Laravel converts AuthorizationException into AccessDeniedHttpException in prepareException() before render callbacks.
            if ($error === null && ($previous = $exception->getPrevious()) !== null) {
                $error = ErrorMap::find($previous::class);
            }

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

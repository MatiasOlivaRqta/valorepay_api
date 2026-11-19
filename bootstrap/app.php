<?php

declare(strict_types=1);

use App\Http\ErrorCode;
use App\Http\ErrorMap;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\TrustProxyBySecret;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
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
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\GetCurrentAdmin\AdminNotFoundException;
use ValorePay\Access\Application\LogIn\InvalidCredentialsException;
use ValorePay\Access\Application\LogIn\TooManyLogInAttemptsException;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\TooManyTwoFactorAttemptsException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorAlreadyEnabledException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotEnabledException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotStartedException;
use ValorePay\Customers\Infrastructure\Http\Auth\TokenFromCookie;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyActiveException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyInactiveException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeNotActiveException;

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
        $middleware->prependToPriorityList(
            AuthenticatesRequests::class,
            TokenFromCookie::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->stopIgnoring(AuthorizationException::class);
        $exceptions->level(FeeNotFoundException::class, LogLevel::INFO);
        $exceptions->level(FeeNotActiveException::class, LogLevel::INFO);
        $exceptions->level(FeeAlreadyInactiveException::class, LogLevel::INFO);
        $exceptions->level(FeeAlreadyActiveException::class, LogLevel::INFO);
        $exceptions->level(InvalidCredentialsException::class, LogLevel::INFO);
        $exceptions->level(InvalidTwoFactorCodeException::class, LogLevel::INFO);
        $exceptions->level(TwoFactorAlreadyEnabledException::class, LogLevel::INFO);
        $exceptions->level(TwoFactorNotEnabledException::class, LogLevel::INFO);
        $exceptions->level(TwoFactorNotStartedException::class, LogLevel::INFO);
        $exceptions->level(TooManyLogInAttemptsException::class, LogLevel::INFO);
        $exceptions->level(TooManyTwoFactorAttemptsException::class, LogLevel::INFO);
        $exceptions->level(AdminNotFoundException::class, LogLevel::INFO);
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

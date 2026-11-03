<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Throwable;
use ValorePay\Access\Application\Admin\GetCurrentAdmin\AdminNotFound;
use ValorePay\Access\Application\Auth\LogIn\InvalidCredentials;
use ValorePay\Access\Application\Auth\LogIn\TooManyLogInAttempts;
use ValorePay\Access\Application\TwoFactor\InvalidTwoFactorCode;
use ValorePay\Access\Application\TwoFactor\VerifyTwoFactorChallenge\TooManyTwoFactorAttempts;
use ValorePay\Access\Domain\Admin\TwoFactorAlreadyEnabled;
use ValorePay\Access\Domain\Admin\TwoFactorNotEnabled;
use ValorePay\Access\Domain\Admin\TwoFactorNotStarted;

final class ErrorMap
{
    /** @var array<class-string<Throwable>, array{status: int, code: ErrorCode, message: string}> */
    public const ERRORS = [
        MissingAbilityException::class => ['status' => 403, 'code' => ErrorCode::Forbidden, 'message' => 'Forbidden.'],
        InvalidCredentials::class => ['status' => 401, 'code' => ErrorCode::InvalidCredentials, 'message' => 'Invalid credentials.'],
        InvalidTwoFactorCode::class => ['status' => 422, 'code' => ErrorCode::InvalidTwoFactorCode, 'message' => 'Invalid two-factor code.'],
        TooManyLogInAttempts::class => ['status' => 429, 'code' => ErrorCode::TooManyLogInAttempts, 'message' => 'Too many login attempts. Try again later.'],
        TooManyTwoFactorAttempts::class => ['status' => 429, 'code' => ErrorCode::TooManyTwoFactorAttempts, 'message' => 'Too many wrong codes. Try again later.'],
        TwoFactorAlreadyEnabled::class => ['status' => 409, 'code' => ErrorCode::TwoFactorAlreadyEnabled, 'message' => 'Two-factor authentication is already enabled.'],
        TwoFactorNotEnabled::class => ['status' => 409, 'code' => ErrorCode::TwoFactorNotEnabled, 'message' => 'Two-factor authentication is not enabled.'],
        TwoFactorNotStarted::class => ['status' => 409, 'code' => ErrorCode::TwoFactorNotStarted, 'message' => 'Two-factor linking was not started.'],
        AuthenticationException::class => ['status' => 401, 'code' => ErrorCode::Unauthenticated, 'message' => 'Unauthenticated.'],
        AdminNotFound::class => ['status' => 401, 'code' => ErrorCode::Unauthenticated, 'message' => 'Unauthenticated.'],
        ValidationException::class => ['status' => 422, 'code' => ErrorCode::ValidationError, 'message' => 'The given data was invalid.'],
    ];

    /** @return array{status: int, code: ErrorCode, message: string}|null */
    public static function find(string $exceptionClass): ?array
    {
        foreach (self::ERRORS as $class => $error) {
            if (is_a($exceptionClass, $class, true)) {
                return $error;
            }
        }

        return null;
    }
}

<?php

declare(strict_types=1);

namespace App\Http;

enum ErrorCode: string
{
    case Forbidden = 'FORBIDDEN';
    case InternalError = 'INTERNAL_ERROR';
    case InvalidCredentials = 'INVALID_CREDENTIALS';
    case InvalidTwoFactorCode = 'INVALID_TWO_FACTOR_CODE';
    case TooManyLogInAttempts = 'TOO_MANY_LOGIN_ATTEMPTS';
    case TooManyTwoFactorAttempts = 'TOO_MANY_TWO_FACTOR_ATTEMPTS';
    case TwoFactorAlreadyEnabled = 'TWO_FACTOR_ALREADY_ENABLED';
    case TwoFactorNotEnabled = 'TWO_FACTOR_NOT_ENABLED';
    case TwoFactorNotStarted = 'TWO_FACTOR_NOT_STARTED';
    case Unauthenticated = 'UNAUTHENTICATED';
    case ValidationError = 'VALIDATION_ERROR';
}

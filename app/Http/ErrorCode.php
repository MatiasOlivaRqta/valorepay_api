<?php

declare(strict_types=1);

namespace App\Http;

enum ErrorCode: string
{
    case InvalidCredentials = 'INVALID_CREDENTIALS';
    case Unauthenticated = 'UNAUTHENTICATED';
    case ValidationError = 'VALIDATION_ERROR';
}

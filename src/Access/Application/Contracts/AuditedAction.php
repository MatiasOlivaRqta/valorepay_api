<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Contracts;

enum AuditedAction: string
{
    case PasswordVerified = 'password_verified';
    case LoggedIn = 'logged_in';
    case LoggedOut = 'logged_out';
    case RecoveryCodeUsed = 'recovery_code_used';
}

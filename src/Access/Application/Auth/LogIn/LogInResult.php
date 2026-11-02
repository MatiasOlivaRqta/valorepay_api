<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Auth\LogIn;

final readonly class LogInResult
{
    public function __construct(
        public readonly TwoFactorStep $step,
        public readonly IssuedToken $token,
    ) {}
}

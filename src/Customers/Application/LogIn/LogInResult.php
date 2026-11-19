<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\LogIn;

final readonly class LogInResult
{
    public function __construct(
        public TwoFactorStep $step,
        public string $token,
    ) {}
}

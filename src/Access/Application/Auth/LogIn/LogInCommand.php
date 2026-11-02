<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Auth\LogIn;

final readonly class LogInCommand
{
    public function __construct(
        public readonly string $email,
        public readonly string $password,
        public readonly string $ipAddress,
    ) {}
}

<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\LogIn;

final readonly class LogInCommand
{
    public function __construct(
        public string $email,
        public string $password,
        public string $ipAddress,
    ) {}
}

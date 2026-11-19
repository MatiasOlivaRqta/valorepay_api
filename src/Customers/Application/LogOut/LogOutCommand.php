<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\LogOut;

final readonly class LogOutCommand
{
    public function __construct(
        public readonly string $customerId,
        public readonly string $ipAddress,
    ) {}
}

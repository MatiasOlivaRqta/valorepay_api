<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\LogOut;

final readonly class LogOutCommand
{
    public function __construct(
        public readonly string $adminId,
        public readonly string $ipAddress,
    ) {}
}

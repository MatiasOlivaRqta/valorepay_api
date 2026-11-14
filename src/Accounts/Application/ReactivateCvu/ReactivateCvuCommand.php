<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\ReactivateCvu;

final readonly class ReactivateCvuCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $customerId,
        public string $cvuId,
    ) {}
}

<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\DeactivateCvu;

final readonly class DeactivateCvuCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $customerId,
        public string $cvuId,
        public string $code,
    ) {}
}

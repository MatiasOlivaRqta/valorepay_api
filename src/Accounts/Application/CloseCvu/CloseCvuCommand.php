<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\CloseCvu;

final readonly class CloseCvuCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $customerId,
        public string $cvuId,
        public string $code,
    ) {}
}

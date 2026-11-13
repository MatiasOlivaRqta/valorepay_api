<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\ChangeCvuAlias;

final readonly class ChangeCvuAliasCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $customerId,
        public string $cvuId,
        public string $alias,
    ) {}
}

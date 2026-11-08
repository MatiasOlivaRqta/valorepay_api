<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ReactivateCustomer;

final readonly class ReactivateCustomerCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $customerId,
    ) {}
}

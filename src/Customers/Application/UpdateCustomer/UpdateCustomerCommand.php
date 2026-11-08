<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\UpdateCustomer;

use DateTimeImmutable;
use ValorePay\Customers\Domain\Customer\CustomerProfile;

final readonly class UpdateCustomerCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $customerId,
        public string $email,
        public CustomerProfile $profile,
        public DateTimeImmutable $now,
    ) {}
}

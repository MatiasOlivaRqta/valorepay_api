<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\CreateCustomer;

use DateTimeImmutable;
use ValorePay\Customers\Domain\Customer\CustomerProfile;

final readonly class CreateCustomerCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $email,
        public CustomerProfile $profile,
        public DateTimeImmutable $now,
    ) {}
}

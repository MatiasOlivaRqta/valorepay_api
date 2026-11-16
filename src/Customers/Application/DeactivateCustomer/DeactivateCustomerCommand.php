<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\DeactivateCustomer;

use DateTimeImmutable;

final readonly class DeactivateCustomerCommand
{
    public function __construct(
        public string $adminId,
        public string $ipAddress,
        public string $customerId,
        public DateTimeImmutable $now,
        public CvuFate $cvuFate,
        public ?string $code,
    ) {}
}

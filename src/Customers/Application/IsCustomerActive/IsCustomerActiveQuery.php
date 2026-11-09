<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\IsCustomerActive;

final readonly class IsCustomerActiveQuery
{
    public function __construct(public string $customerId) {}
}

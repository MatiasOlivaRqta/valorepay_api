<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\GetCustomer;

final readonly class GetCustomerCommand
{
    public function __construct(public string $customerId) {}
}

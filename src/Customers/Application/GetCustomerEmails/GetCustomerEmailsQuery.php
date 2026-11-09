<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\GetCustomerEmails;

final readonly class GetCustomerEmailsQuery
{
    /** @param list<string> $customerIds */
    public function __construct(public array $customerIds) {}
}

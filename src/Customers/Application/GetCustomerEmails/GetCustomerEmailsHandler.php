<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\GetCustomerEmails;

use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class GetCustomerEmailsHandler
{
    public function __construct(private readonly CustomerRepositoryInterface $customers) {}

    /** @return array<string, string> */
    public function handle(GetCustomerEmailsQuery $query): array
    {
        return $this->customers->emailsByIds($query->customerIds);
    }
}

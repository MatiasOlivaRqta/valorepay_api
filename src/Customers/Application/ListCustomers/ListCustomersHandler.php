<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ListCustomers;

use ValorePay\Customers\Domain\Customer\CustomerPage;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class ListCustomersHandler
{
    public function __construct(private readonly CustomerRepositoryInterface $customers) {}

    public function handle(ListCustomersCommand $command): CustomerPage
    {
        return $this->customers->paginate($command->page, $command->perPage, $command->filters);
    }
}

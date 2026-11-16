<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ListCustomers;

use ValorePay\Customers\Application\Contracts\CustomerCvuStatusInterface;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class ListCustomersHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly CustomerCvuStatusInterface $cvuStatus,
    ) {}

    public function handle(ListCustomersCommand $command): CustomerList
    {
        $page = $this->customers->paginate($command->page, $command->perPage, $command->filters);
        $customerIds = array_map(static fn (Customer $customer): string => $customer->id()->value, $page->customers);

        return new CustomerList($page, $this->cvuStatus->failedAmong($customerIds));
    }
}

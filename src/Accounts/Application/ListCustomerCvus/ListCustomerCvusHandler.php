<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\ListCustomerCvus;

use ValorePay\Accounts\Application\Contracts\CustomerDirectoryInterface;
use ValorePay\Accounts\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Accounts\Domain\Cvu\CvuPage;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;

final class ListCustomerCvusHandler
{
    public function __construct(
        private readonly CvuRepositoryInterface $cvus,
        private readonly CustomerDirectoryInterface $customers,
    ) {}

    public function handle(ListCustomerCvusCommand $command): CvuPage
    {
        if (! $this->customers->exists($command->filters->customerId)) {
            throw new CustomerNotFoundException;
        }

        return $this->cvus->paginateForCustomer($command->filters, $command->page, $command->perPage);
    }
}

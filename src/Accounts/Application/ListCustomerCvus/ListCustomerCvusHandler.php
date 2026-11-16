<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\ListCustomerCvus;

use ValorePay\Accounts\Application\Contracts\CustomerDirectoryInterface;
use ValorePay\Accounts\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvuRepositoryInterface;

final class ListCustomerCvusHandler
{
    public function __construct(
        private readonly CvuRepositoryInterface $cvus,
        private readonly CustomerDirectoryInterface $customers,
        private readonly PendingCvuRepositoryInterface $pendingCvus,
    ) {}

    public function handle(ListCustomerCvusCommand $command): CustomerCvus
    {
        if (! $this->customers->exists($command->filters->customerId)) {
            throw new CustomerNotFoundException;
        }

        return new CustomerCvus(
            $this->cvus->paginateForCustomer($command->filters, $command->page, $command->perPage),
            $this->pendingCvus->findByCustomer($command->filters->customerId),
        );
    }
}

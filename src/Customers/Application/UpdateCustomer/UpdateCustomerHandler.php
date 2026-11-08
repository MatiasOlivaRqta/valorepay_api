<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\UpdateCustomer;

use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\CustomerChange;
use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class UpdateCustomerHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly CustomerAuditTrailInterface $audit,
        private readonly TransactionManagerInterface $transactions,
    ) {}

    public function handle(UpdateCustomerCommand $command): Customer
    {
        return $this->transactions->run(fn (): Customer => $this->update($command));
    }

    private function update(UpdateCustomerCommand $command): Customer
    {
        $customer = $this->customers->findByIdForUpdate(new CustomerId($command->customerId))
            ?? throw new CustomerNotFoundException;
        $updated = $customer->update($command->email, $command->profile, $command->now);

        $this->customers->save($updated);
        $this->audit->recordCustomerUpdated($command->adminId, $command->ipAddress, new CustomerChange($customer, $updated));

        return $updated;
    }
}

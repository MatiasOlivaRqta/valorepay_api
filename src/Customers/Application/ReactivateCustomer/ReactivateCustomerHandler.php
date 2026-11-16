<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ReactivateCustomer;

use ValorePay\Customers\Application\Contracts\CustomerAccountsInterface;
use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\CustomerChange;
use ValorePay\Customers\Application\Contracts\CustomerCvusChange;
use ValorePay\Customers\Application\Contracts\CustomerFeesChange;
use ValorePay\Customers\Application\Contracts\CustomerFeesInterface;
use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class ReactivateCustomerHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly CustomerAuditTrailInterface $audit,
        private readonly TransactionManagerInterface $transactions,
        private readonly CustomerFeesInterface $fees,
        private readonly CustomerAccountsInterface $accounts,
    ) {}

    public function handle(ReactivateCustomerCommand $command): Customer
    {
        return $this->transactions->run(fn (): Customer => $this->reactivate($command));
    }

    private function reactivate(ReactivateCustomerCommand $command): Customer
    {
        $customer = $this->customers->findByIdForUpdate(new CustomerId($command->customerId))
            ?? throw new CustomerNotFoundException;
        $reactivated = $customer->reactivate();

        $this->customers->save($reactivated);
        $this->fees->reactivateFor(new CustomerFeesChange($command->customerId, $command->adminId, $command->ipAddress));
        $this->accounts->reactivateCvusFor(new CustomerCvusChange($command->customerId, $command->adminId, $command->ipAddress));
        $this->audit->recordCustomerReactivated($command->adminId, $command->ipAddress, new CustomerChange($customer, $reactivated));

        return $reactivated;
    }
}

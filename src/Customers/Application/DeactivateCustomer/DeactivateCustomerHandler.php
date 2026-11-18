<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\DeactivateCustomer;

use ValorePay\Customers\Application\Contracts\CustomerAccountsInterface;
use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\CustomerChange;
use ValorePay\Customers\Application\Contracts\CustomerCvusChange;
use ValorePay\Customers\Application\Contracts\CustomerDeactivationLockInterface;
use ValorePay\Customers\Application\Contracts\CustomerFeesChange;
use ValorePay\Customers\Application\Contracts\CustomerFeesInterface;
use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;
use ValorePay\Customers\Application\Contracts\TwoFactorConfirmationInterface;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerAlreadyDeactivatedException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerPendingActivationException;

final class DeactivateCustomerHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly CustomerAuditTrailInterface $audit,
        private readonly TransactionManagerInterface $transactions,
        private readonly CustomerFeesInterface $fees,
        private readonly CustomerAccountsInterface $accounts,
        private readonly TwoFactorConfirmationInterface $confirmation,
        private readonly CustomerDeactivationLockInterface $lock,
    ) {}

    /**
     * @throws CustomerNotFoundException
     * @throws CustomerAlreadyDeactivatedException
     * @throws CustomerDeactivationInProgressException
     */
    public function handle(DeactivateCustomerCommand $command): Customer
    {
        if ($command->cvuFate === CvuFate::Close) {
            if (! $this->lock->acquire($command->customerId)) {
                throw new CustomerDeactivationInProgressException;
            }

            try {
                $customer = $this->customers->findById(new CustomerId($command->customerId))
                    ?? throw new CustomerNotFoundException;

                if ($customer->deletedAt() !== null) {
                    throw new CustomerAlreadyDeactivatedException;
                }

                if (! $customer->active()) {
                    throw new CustomerPendingActivationException;
                }

                $this->confirmation->confirm($command->adminId, $command->code ?? '');
                $this->accounts->closeCvusFor(new CustomerCvusChange($command->customerId, $command->adminId, $command->ipAddress));

                return $this->transactions->run(fn (): Customer => $this->deactivate($command));
            } finally {
                $this->lock->release($command->customerId);
            }
        }

        return $this->transactions->run(fn (): Customer => $this->deactivate($command));
    }

    private function deactivate(DeactivateCustomerCommand $command): Customer
    {
        $customer = $this->customers->findByIdForUpdate(new CustomerId($command->customerId))
            ?? throw new CustomerNotFoundException;
        $deactivated = $customer->deactivate($command->now);

        $this->customers->save($deactivated);
        $this->fees->deactivateFor(new CustomerFeesChange($command->customerId, $command->adminId, $command->ipAddress));

        if ($command->cvuFate === CvuFate::ReceiveOnly) {
            $this->accounts->deactivateCvusFor(new CustomerCvusChange($command->customerId, $command->adminId, $command->ipAddress));
        }

        $this->audit->recordCustomerDeactivated($command->adminId, $command->ipAddress, new CustomerChange($customer, $deactivated));

        return $deactivated;
    }
}

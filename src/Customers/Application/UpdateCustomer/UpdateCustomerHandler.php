<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\UpdateCustomer;

use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\CustomerChange;
use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;
use ValorePay\Customers\Application\EmailConfirmation\EmailConfirmationLinkSender;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class UpdateCustomerHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly CustomerAuditTrailInterface $audit,
        private readonly TransactionManagerInterface $transactions,
        private readonly EmailConfirmationLinkSender $linkSender,
    ) {}

    public function handle(UpdateCustomerCommand $command): UpdateCustomerResult
    {
        return $this->transactions->run(fn (): UpdateCustomerResult => $this->update($command));
    }

    private function update(UpdateCustomerCommand $command): UpdateCustomerResult
    {
        $customer = $this->customers->findByIdForUpdate(new CustomerId($command->customerId))
            ?? throw new CustomerNotFoundException;
        $updated = $customer->update($command->email, $command->profile, $command->now);
        $link = $customer->email() !== $updated->email()
            ? $this->linkSender->issue($updated, $command->now)
            : null;
        $updated = $link->customer ?? $updated;

        $this->customers->save($updated);

        if ($link !== null) {
            $this->linkSender->send($link);
        }

        $this->audit->recordCustomerUpdated($command->adminId, $command->ipAddress, new CustomerChange($customer, $updated));

        return new UpdateCustomerResult($updated, $link !== null);
    }
}

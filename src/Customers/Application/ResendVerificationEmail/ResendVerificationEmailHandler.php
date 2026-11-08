<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ResendVerificationEmail;

use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\VerificationLink\VerificationLinkSender;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotPendingException;
use ValorePay\Customers\Domain\Customer\Exceptions\VerificationEmailCooldownException;

final class ResendVerificationEmailHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly VerificationLinkSender $linkSender,
        private readonly CustomerAuditTrailInterface $audit,
        private readonly TransactionManagerInterface $transactions,
    ) {}

    /**
     * @throws CustomerNotFoundException
     * @throws CustomerNotPendingException
     * @throws VerificationEmailCooldownException
     */
    public function handle(ResendVerificationEmailCommand $command): bool
    {
        return $this->transactions->run(fn (): bool => $this->resend($command));
    }

    private function resend(ResendVerificationEmailCommand $command): bool
    {
        $customer = $this->findCustomer($command->customerId);
        $customer->assertCanResendVerificationEmail($command->now);

        if (! $this->linkSender->send($customer)) {
            $this->audit->recordVerificationEmailResendFailed($command->adminId, $command->ipAddress, $customer->id()->value);

            return false;
        }

        $this->customers->save($customer->markVerificationEmailSent($command->now));
        $this->audit->recordVerificationEmailResent($command->adminId, $command->ipAddress, $customer->id()->value);

        return true;
    }

    private function findCustomer(string $customerId): Customer
    {
        return $this->customers->findByIdForUpdate(new CustomerId($customerId)) ?? throw new CustomerNotFoundException;
    }
}

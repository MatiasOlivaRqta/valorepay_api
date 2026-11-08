<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\CreateCustomer;

use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\VerificationLink\VerificationLinkSender;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class CreateCustomerHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly VerificationLinkSender $linkSender,
        private readonly CustomerAuditTrailInterface $audit,
    ) {}

    public function handle(CreateCustomerCommand $command): CreateCustomerResult
    {
        $command->profile->assertIsAdult($command->now);

        $customerId = $this->customers->nextId();
        $customer = Customer::register($customerId, $command->email, $command->profile);
        $this->customers->save($customer);
        $this->audit->recordCustomerCreated($command->adminId, $command->ipAddress, $customer);

        $verificationLinkSent = $this->linkSender->send($customer);

        if (! $verificationLinkSent) {
            return new CreateCustomerResult($customer, false);
        }

        $customer = $customer->markVerificationEmailSent($command->now);
        $this->customers->save($customer);

        return new CreateCustomerResult($customer, true);
    }
}

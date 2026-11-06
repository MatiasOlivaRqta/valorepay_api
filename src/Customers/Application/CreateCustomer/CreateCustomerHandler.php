<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\CreateCustomer;

use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\IdentityVerificationGatewayInterface;
use ValorePay\Customers\Application\Contracts\VerificationEmailSenderInterface;
use ValorePay\Customers\Application\Exceptions\IdentityVerificationUnavailableException;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class CreateCustomerHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly IdentityVerificationGatewayInterface $gateway,
        private readonly VerificationEmailSenderInterface $emails,
        private readonly CustomerAuditTrailInterface $audit,
    ) {}

    public function handle(CreateCustomerCommand $command): CreateCustomerResult
    {
        $customerId = $this->customers->nextId();
        $customer = Customer::register($customerId, $command->email, $command->profile);
        $this->customers->save($customer);
        $this->audit->recordCustomerCreated($command->adminId, $command->ipAddress);

        return new CreateCustomerResult($customer, $this->sendVerificationLink($customer));
    }

    private function sendVerificationLink(Customer $customer): bool
    {
        try {
            $link = $this->gateway->createLink($customer->id(), $customer->profile()->type);
            $this->emails->send($customer->email(), $link);
        } catch (IdentityVerificationUnavailableException|VerificationEmailFailedException) {
            return false;
        }

        return true;
    }
}

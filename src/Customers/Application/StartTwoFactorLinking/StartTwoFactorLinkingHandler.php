<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\StartTwoFactorLinking;

use ValorePay\Customers\Application\Contracts\TwoFactorEnrollmentInterface;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class StartTwoFactorLinkingHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly TwoFactorEnrollmentInterface $enrollment,
    ) {}

    public function handle(StartTwoFactorLinkingCommand $command): string
    {
        $customer = $this->customers->findById(new CustomerId($command->customerId))
            ?? throw new CustomerNotFoundException;
        $secret = $this->enrollment->generateSecret();
        $customer = $customer->startTwoFactorLinking($secret);
        $this->customers->save($customer);

        return $this->enrollment->qrCodeDataUri($secret, $customer->email());
    }
}

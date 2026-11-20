<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ConfirmCustomerTwoFactorCode;

use ValorePay\Customers\Application\Contracts\TwoFactorAttemptLimiterInterface;
use ValorePay\Customers\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Customers\Application\VerifyTwoFactorChallenge\TooManyTwoFactorAttemptsException;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class ConfirmCustomerTwoFactorCodeHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly TwoFactorCodeVerifierInterface $verifier,
        private readonly TwoFactorAttemptLimiterInterface $attempts,
    ) {}

    public function handle(ConfirmCustomerTwoFactorCodeCommand $command): void
    {
        if ($this->attempts->isLockedOut($command->customerId)) {
            throw new TooManyTwoFactorAttemptsException;
        }

        $customer = $this->customers->findById(new CustomerId($command->customerId)) ?? throw new CustomerNotFoundException;

        if (! $this->verifier->verify($customer->twoFactorSecretToVerify(), $command->code)) {
            $this->attempts->recordFailure($command->customerId);

            throw new InvalidTwoFactorCodeException;
        }

        $this->attempts->clear($command->customerId);
    }
}

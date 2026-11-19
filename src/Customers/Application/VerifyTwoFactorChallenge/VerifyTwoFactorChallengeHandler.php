<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\VerifyTwoFactorChallenge;

use ValorePay\Customers\Application\Contracts\ClientTokensInterface;
use ValorePay\Customers\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class VerifyTwoFactorChallengeHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly TwoFactorCodeVerifierInterface $verifier,
        private readonly ClientTokensInterface $tokens,
    ) {}

    public function handle(VerifyTwoFactorChallengeCommand $command): string
    {
        $customer = $this->customers->findById(new CustomerId($command->customerId))
            ?? throw new CustomerNotFoundException;

        if (! $this->verifier->verify($customer->twoFactorSecretToVerify(), $command->code)) {
            throw new InvalidTwoFactorCodeException;
        }

        $this->tokens->revokeTwoFactorTokens($customer->id());

        return $this->tokens->issueClientToken($customer->id());
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ConfirmTwoFactorLinking;

use ValorePay\Customers\Application\Contracts\ClientTokensInterface;
use ValorePay\Customers\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class ConfirmTwoFactorLinkingHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly TwoFactorCodeVerifierInterface $verifier,
        private readonly ClientTokensInterface $tokens,
    ) {}

    public function handle(ConfirmTwoFactorLinkingCommand $command): string
    {
        $customer = $this->customers->findById(new CustomerId($command->customerId))
            ?? throw new CustomerNotFoundException;

        if (! $this->verifier->verify($customer->pendingTwoFactorSecretToConfirm(), $command->code)) {
            throw new InvalidTwoFactorCodeException;
        }

        $customer = $customer->confirmTwoFactorLinking();
        $this->customers->save($customer);
        $this->tokens->revokeTwoFactorTokens($customer->id());

        return $this->tokens->issueClientToken($customer->id());
    }
}

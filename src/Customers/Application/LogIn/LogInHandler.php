<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\LogIn;

use ValorePay\Customers\Application\Contracts\ClientTokensInterface;
use ValorePay\Customers\Application\Contracts\PasswordHasherInterface;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;

final class LogInHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly PasswordHasherInterface $hasher,
        private readonly ClientTokensInterface $tokens,
    ) {}

    public function handle(LogInCommand $command): LogInResult
    {
        $customer = $this->customers->findByEmail($command->email);
        $passwordHash = $customer?->passwordHash();

        if ($passwordHash === null) {
            $this->hasher->hash($command->password);

            throw new InvalidCredentialsException;
        }

        $passwordIsValid = $this->hasher->verify($command->password, $passwordHash);

        if (! $passwordIsValid || ! $customer->canLogIn()) {
            throw new InvalidCredentialsException;
        }

        return new LogInResult(
            $customer->isTwoFactorEnabled() ? TwoFactorStep::Challenge : TwoFactorStep::Setup,
            $this->tokens->issueTwoFactorToken($customer->id()),
        );
    }
}

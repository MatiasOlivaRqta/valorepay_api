<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\CreatePassword;

use ValorePay\Customers\Application\Contracts\PasswordHasherInterface;
use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotActiveException;
use ValorePay\Customers\Domain\Customer\Exceptions\PasswordTokenExpiredException;
use ValorePay\Customers\Domain\Customer\PasswordPolicy;

final class CreatePasswordHandler
{
    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly PasswordHasherInterface $hasher,
        private readonly TransactionManagerInterface $transactions,
    ) {}

    public function handle(CreatePasswordCommand $command): void
    {
        $this->transactions->run(function () use ($command): void {
            $customer = $this->customers->findByPasswordTokenForUpdate(hash('sha256', $command->token));

            if ($customer === null) {
                throw new InvalidPasswordTokenException;
            }

            PasswordPolicy::assertValid($command->password);

            try {
                $customer = $customer->setPassword($this->hasher->hash($command->password), $command->now);
            } catch (CustomerNotActiveException|PasswordTokenExpiredException) {
                throw new InvalidPasswordTokenException;
            }

            $this->customers->save($customer);
        });
    }
}

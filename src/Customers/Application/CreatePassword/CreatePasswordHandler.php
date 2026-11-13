<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\CreatePassword;

use ValorePay\Customers\Application\Contracts\CustomerAccountRequest;
use ValorePay\Customers\Application\Contracts\CustomerAccountsInterface;
use ValorePay\Customers\Application\Contracts\PasswordHasherInterface;
use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotActiveException;
use ValorePay\Customers\Domain\Customer\Exceptions\PasswordTokenExpiredException;
use ValorePay\Customers\Domain\Customer\PasswordPolicy;
use ValorePay\Customers\Domain\CustomerDocument\CustomerDocumentRepositoryInterface;
use ValorePay\Customers\Domain\CustomerDocument\DocumentType;

final class CreatePasswordHandler
{
    private const PERSON_TYPE_CLIENT = 'F';

    private const PERSON_TYPE_BUSINESS = 'J';

    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly PasswordHasherInterface $hasher,
        private readonly TransactionManagerInterface $transactions,
        private readonly CustomerDocumentRepositoryInterface $documents,
        private readonly CustomerAccountsInterface $accounts,
    ) {}

    public function handle(CreatePasswordCommand $command): void
    {
        $customer = $this->transactions->run(function () use ($command): Customer {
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

            return $customer;
        });

        $this->openAccount($customer);
    }

    private function openAccount(Customer $customer): void
    {
        $this->accounts->openFor(new CustomerAccountRequest(
            $customer->id()->value,
            $this->ownerName($customer->profile()),
            $this->documents->find($customer->id(), DocumentType::TaxId),
            $this->personType($customer->profile()->type),
        ));
    }

    private function ownerName(CustomerProfile $profile): string
    {
        return match ($profile->type) {
            CustomerType::Business => (string) $profile->nick,
            CustomerType::Client => $profile->firstName.' '.$profile->lastName,
        };
    }

    private function personType(CustomerType $type): string
    {
        return match ($type) {
            CustomerType::Client => self::PERSON_TYPE_CLIENT,
            CustomerType::Business => self::PERSON_TYPE_BUSINESS,
        };
    }
}

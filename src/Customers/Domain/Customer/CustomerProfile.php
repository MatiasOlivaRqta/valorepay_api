<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

use DateTimeImmutable;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerUnderageException;
use ValorePay\Customers\Domain\Customer\Exceptions\InvalidCustomerProfileException;

final readonly class CustomerProfile
{
    public ?string $nick;

    public bool $isPep;

    public function __construct(
        public CustomerType $type,
        ?string $nick,
        public ?string $firstName,
        public ?string $lastName,
        public ?DateTimeImmutable $dob,
        public ?Gender $gender,
        bool $isPep,
    ) {
        if ($type === CustomerType::Business && $nick === null) {
            throw new InvalidCustomerProfileException;
        }

        if ($type === CustomerType::Client && ($firstName === null || $lastName === null || $dob === null || $gender === null)) {
            throw new InvalidCustomerProfileException;
        }

        $this->nick = $type === CustomerType::Client ? null : $nick;
        $this->isPep = $type === CustomerType::Business ? false : $isPep;
    }

    public function holderName(): string
    {
        return match ($this->type) {
            CustomerType::Business => (string) $this->nick,
            CustomerType::Client => $this->firstName.' '.$this->lastName,
        };
    }

    public function assertIsAdult(DateTimeImmutable $today): void
    {
        if ($this->type === CustomerType::Client && $this->dob !== null && $this->dob->format('Y-m-d') > $today->modify('-18 years')->format('Y-m-d')) {
            throw new CustomerUnderageException;
        }
    }
}

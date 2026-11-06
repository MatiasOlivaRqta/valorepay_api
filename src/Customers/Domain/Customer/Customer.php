<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

use DateTimeImmutable;

final readonly class Customer
{
    public function __construct(
        private CustomerId $id,
        private string $firstName,
        private string $lastName,
        private string $email,
        private bool $active,
        private bool $transfer,
        private ?DateTimeImmutable $deletedAt,
    ) {}

    public function id(): CustomerId
    {
        return $this->id;
    }

    public function firstName(): string
    {
        return $this->firstName;
    }

    public function lastName(): string
    {
        return $this->lastName;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function active(): bool
    {
        return $this->active;
    }

    public function transfer(): bool
    {
        return $this->transfer;
    }

    public function deletedAt(): ?DateTimeImmutable
    {
        return $this->deletedAt;
    }
}

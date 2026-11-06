<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

use DateTimeImmutable;

final readonly class Customer
{
    public function __construct(
        private CustomerId $id,
        private string $email,
        private CustomerProfile $profile,
        private bool $active,
        private bool $transfer,
        private ?DateTimeImmutable $deletedAt,
    ) {}

    public static function register(CustomerId $id, string $email, CustomerProfile $profile): self
    {
        return new self($id, $email, $profile, false, false, null);
    }

    public function id(): CustomerId
    {
        return $this->id;
    }

    public function firstName(): ?string
    {
        return $this->profile->firstName;
    }

    public function lastName(): ?string
    {
        return $this->profile->lastName;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function profile(): CustomerProfile
    {
        return $this->profile;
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

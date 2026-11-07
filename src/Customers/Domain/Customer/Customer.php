<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

use DateInterval;
use DateTimeImmutable;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotPendingException;
use ValorePay\Customers\Domain\Customer\Exceptions\VerificationEmailCooldownException;

final readonly class Customer
{
    private const VERIFICATION_EMAIL_COOLDOWN = 'PT1M';

    public function __construct(
        private CustomerId $id,
        private string $email,
        private CustomerProfile $profile,
        private bool $active,
        private bool $transfer,
        private ?DateTimeImmutable $deletedAt,
        private ?DateTimeImmutable $verificationEmailSentAt = null,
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

    /**
     * @throws CustomerNotPendingException
     * @throws VerificationEmailCooldownException
     */
    public function assertCanResendVerificationEmail(DateTimeImmutable $now): void
    {
        if (! $this->isPendingVerification()) {
            throw new CustomerNotPendingException;
        }

        if ($this->verificationEmailSentAt === null) {
            return;
        }

        if ($now < $this->verificationEmailSentAt->add(new DateInterval(self::VERIFICATION_EMAIL_COOLDOWN))) {
            throw new VerificationEmailCooldownException;
        }
    }

    public function transfer(): bool
    {
        return $this->transfer;
    }

    public function deletedAt(): ?DateTimeImmutable
    {
        return $this->deletedAt;
    }

    public function verificationEmailSentAt(): ?DateTimeImmutable
    {
        return $this->verificationEmailSentAt;
    }

    public function markVerificationEmailSent(DateTimeImmutable $sentAt): self
    {
        return new self(
            $this->id,
            $this->email,
            $this->profile,
            $this->active,
            $this->transfer,
            $this->deletedAt,
            $sentAt,
        );
    }

    /**
     * @throws CustomerNotPendingException
     */
    public function activate(): self
    {
        if (! $this->isPendingVerification()) {
            throw new CustomerNotPendingException;
        }

        return new self(
            $this->id,
            $this->email,
            $this->profile,
            true,
            true,
            $this->deletedAt,
            $this->verificationEmailSentAt,
        );
    }

    public function isPendingVerification(): bool
    {
        return ! $this->active && $this->deletedAt === null;
    }
}

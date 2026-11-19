<?php

declare(strict_types=1);

namespace ValorePay\Customers\Domain\Customer;

use DateInterval;
use DateTimeImmutable;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerAlreadyDeactivatedException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotActiveException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotDeactivatedException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotPendingException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerPendingActivationException;
use ValorePay\Customers\Domain\Customer\Exceptions\EmailConfirmationTokenExpiredException;
use ValorePay\Customers\Domain\Customer\Exceptions\PasswordAlreadySetException;
use ValorePay\Customers\Domain\Customer\Exceptions\PasswordTokenExpiredException;
use ValorePay\Customers\Domain\Customer\Exceptions\RecoveryCodeNotFoundException;
use ValorePay\Customers\Domain\Customer\Exceptions\TwoFactorAlreadyEnabledException;
use ValorePay\Customers\Domain\Customer\Exceptions\TwoFactorNotEnabledException;
use ValorePay\Customers\Domain\Customer\Exceptions\TwoFactorNotStartedException;
use ValorePay\Customers\Domain\Customer\Exceptions\VerificationEmailCooldownException;

final readonly class Customer
{
    private const VERIFICATION_EMAIL_COOLDOWN = 'PT1M';

    private const PASSWORD_TOKEN_TTL = 'PT10M';

    private const EMAIL_CONFIRMATION_TOKEN_TTL = 'PT10M';

    /** @param list<RecoveryCode> $recoveryCodes */
    public function __construct(
        private CustomerId $id,
        private string $email,
        private CustomerProfile $profile,
        private bool $active,
        private bool $transfer,
        private ?DateTimeImmutable $deletedAt,
        private ?DateTimeImmutable $verificationEmailSentAt = null,
        private ?string $passwordHash = null,
        private ?string $passwordTokenHash = null,
        private ?DateTimeImmutable $passwordTokenExpiresAt = null,
        private ?DateTimeImmutable $emailVerifiedAt = null,
        private ?string $emailConfirmationTokenHash = null,
        private ?DateTimeImmutable $emailConfirmationTokenExpiresAt = null,
        private ?string $twoFactorSecret = null,
        private ?string $pendingTwoFactorSecret = null,
        private array $recoveryCodes = [],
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

    public function emailVerifiedAt(): ?DateTimeImmutable
    {
        return $this->emailVerifiedAt;
    }

    public function update(string $email, CustomerProfile $profile, DateTimeImmutable $today): self
    {
        $profile->assertIsAdult($today);

        if ($this->deletedAt !== null) {
            throw new CustomerAlreadyDeactivatedException;
        }

        return new self(
            $this->id,
            $email,
            $profile,
            $this->active,
            $this->transfer,
            $this->deletedAt,
            $this->verificationEmailSentAt,
            $this->passwordHash,
            $this->passwordTokenHash,
            $this->passwordTokenExpiresAt,
            $email === $this->email ? $this->emailVerifiedAt : null,
            $this->emailConfirmationTokenHash,
            $this->emailConfirmationTokenExpiresAt,
            $this->twoFactorSecret,
            $this->pendingTwoFactorSecret,
            $this->recoveryCodes,
        );
    }

    public function active(): bool
    {
        return $this->active;
    }

    /** @return array{type: string, email: string, active: bool, transfer: bool} */
    public function auditSnapshot(): array
    {
        return [
            'type' => $this->profile->type->value,
            'email' => $this->email,
            'active' => $this->active,
            'transfer' => $this->transfer,
        ];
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
            $this->passwordHash,
            $this->passwordTokenHash,
            $this->passwordTokenExpiresAt,
            $this->emailVerifiedAt,
            $this->emailConfirmationTokenHash,
            $this->emailConfirmationTokenExpiresAt,
            $this->twoFactorSecret,
            $this->pendingTwoFactorSecret,
            $this->recoveryCodes,
        );
    }

    /**
     * @throws CustomerNotPendingException
     */
    public function activate(DateTimeImmutable $now): self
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
            $this->passwordHash,
            $this->passwordTokenHash,
            $this->passwordTokenExpiresAt,
            $now,
            $this->emailConfirmationTokenHash,
            $this->emailConfirmationTokenExpiresAt,
            $this->twoFactorSecret,
            $this->pendingTwoFactorSecret,
            $this->recoveryCodes,
        );
    }

    /**
     * @throws CustomerAlreadyDeactivatedException
     * @throws CustomerPendingActivationException
     */
    public function deactivate(DateTimeImmutable $now): self
    {
        if ($this->deletedAt !== null) {
            throw new CustomerAlreadyDeactivatedException;
        }

        if (! $this->active) {
            throw new CustomerPendingActivationException;
        }

        return new self(
            $this->id,
            $this->email,
            $this->profile,
            false,
            false,
            $now,
            $this->verificationEmailSentAt,
            $this->passwordHash,
            $this->passwordTokenHash,
            $this->passwordTokenExpiresAt,
            $this->emailVerifiedAt,
            $this->emailConfirmationTokenHash,
            $this->emailConfirmationTokenExpiresAt,
            $this->twoFactorSecret,
            $this->pendingTwoFactorSecret,
            $this->recoveryCodes,
        );
    }

    public function reactivate(): self
    {
        if ($this->deletedAt === null) {
            throw new CustomerNotDeactivatedException;
        }

        return new self(
            $this->id,
            $this->email,
            $this->profile,
            true,
            true,
            null,
            $this->verificationEmailSentAt,
            $this->passwordHash,
            $this->passwordTokenHash,
            $this->passwordTokenExpiresAt,
            $this->emailVerifiedAt,
            $this->emailConfirmationTokenHash,
            $this->emailConfirmationTokenExpiresAt,
            $this->twoFactorSecret,
            $this->pendingTwoFactorSecret,
            $this->recoveryCodes,
        );
    }

    public function issuePasswordToken(string $tokenHash, DateTimeImmutable $now): self
    {
        if (! $this->active || $this->deletedAt !== null) {
            throw new CustomerNotActiveException;
        }

        if ($this->passwordHash !== null) {
            throw new PasswordAlreadySetException;
        }

        return new self(
            $this->id,
            $this->email,
            $this->profile,
            $this->active,
            $this->transfer,
            $this->deletedAt,
            $this->verificationEmailSentAt,
            $this->passwordHash,
            $tokenHash,
            $now->add(new DateInterval(self::PASSWORD_TOKEN_TTL)),
            $this->emailVerifiedAt,
            $this->emailConfirmationTokenHash,
            $this->emailConfirmationTokenExpiresAt,
            $this->twoFactorSecret,
            $this->pendingTwoFactorSecret,
            $this->recoveryCodes,
        );
    }

    public function setPassword(string $passwordHash, DateTimeImmutable $now): self
    {
        if (! $this->active || $this->deletedAt !== null) {
            throw new CustomerNotActiveException;
        }

        if ($this->passwordTokenHash === null || $this->passwordTokenExpiresAt === null || $now >= $this->passwordTokenExpiresAt) {
            throw new PasswordTokenExpiredException;
        }

        return new self(
            $this->id,
            $this->email,
            $this->profile,
            $this->active,
            $this->transfer,
            $this->deletedAt,
            $this->verificationEmailSentAt,
            $passwordHash,
            null,
            null,
            $this->emailVerifiedAt,
            $this->emailConfirmationTokenHash,
            $this->emailConfirmationTokenExpiresAt,
            $this->twoFactorSecret,
            $this->pendingTwoFactorSecret,
            $this->recoveryCodes,
        );
    }

    public function canReceivePasswordLink(): bool
    {
        return $this->active && $this->deletedAt === null && $this->passwordHash === null;
    }

    public function passwordHash(): ?string
    {
        return $this->passwordHash;
    }

    public function passwordTokenHash(): ?string
    {
        return $this->passwordTokenHash;
    }

    public function passwordTokenExpiresAt(): ?DateTimeImmutable
    {
        return $this->passwordTokenExpiresAt;
    }

    public function emailConfirmationTokenHash(): ?string
    {
        return $this->emailConfirmationTokenHash;
    }

    public function emailConfirmationTokenExpiresAt(): ?DateTimeImmutable
    {
        return $this->emailConfirmationTokenExpiresAt;
    }

    public function issueEmailConfirmationToken(string $tokenHash, DateTimeImmutable $now): self
    {
        return new self(
            $this->id,
            $this->email,
            $this->profile,
            $this->active,
            $this->transfer,
            $this->deletedAt,
            $this->verificationEmailSentAt,
            $this->passwordHash,
            $this->passwordTokenHash,
            $this->passwordTokenExpiresAt,
            $this->emailVerifiedAt,
            $tokenHash,
            $now->add(new DateInterval(self::EMAIL_CONFIRMATION_TOKEN_TTL)),
            $this->twoFactorSecret,
            $this->pendingTwoFactorSecret,
            $this->recoveryCodes,
        );
    }

    public function confirmEmail(DateTimeImmutable $now): self
    {
        if ($this->deletedAt !== null || $this->emailConfirmationTokenHash === null || $this->emailConfirmationTokenExpiresAt === null || $now >= $this->emailConfirmationTokenExpiresAt) {
            throw new EmailConfirmationTokenExpiredException;
        }

        return new self(
            $this->id,
            $this->email,
            $this->profile,
            $this->active,
            $this->transfer,
            $this->deletedAt,
            $this->verificationEmailSentAt,
            $this->passwordHash,
            $this->passwordTokenHash,
            $this->passwordTokenExpiresAt,
            $now,
            null,
            null,
            $this->twoFactorSecret,
            $this->pendingTwoFactorSecret,
            $this->recoveryCodes,
        );
    }

    public function isPendingVerification(): bool
    {
        return ! $this->active && $this->deletedAt === null;
    }

    public function canLogIn(): bool
    {
        return $this->active && $this->deletedAt === null && $this->passwordHash !== null;
    }

    public function isTwoFactorEnabled(): bool
    {
        return $this->twoFactorSecret !== null;
    }

    public function twoFactorSecret(): ?string
    {
        return $this->twoFactorSecret;
    }

    public function twoFactorSecretToVerify(): string
    {
        return $this->twoFactorSecret ?? throw new TwoFactorNotEnabledException;
    }

    public function pendingTwoFactorSecret(): ?string
    {
        return $this->pendingTwoFactorSecret;
    }

    public function startTwoFactorLinking(string $secret): self
    {
        if ($this->isTwoFactorEnabled()) {
            throw new TwoFactorAlreadyEnabledException;
        }

        return $this->withTwoFactorSecrets($this->twoFactorSecret, $secret);
    }

    public function pendingTwoFactorSecretToConfirm(): string
    {
        return $this->pendingTwoFactorSecret ?? throw new TwoFactorNotStartedException;
    }

    /** @param list<string> $recoveryCodeHashes */
    public function confirmTwoFactorLinking(array $recoveryCodeHashes): self
    {
        return $this->withTwoFactorSecrets(
            $this->pendingTwoFactorSecretToConfirm(),
            null,
            array_map(static fn (string $hash): RecoveryCode => new RecoveryCode($hash), $recoveryCodeHashes),
        );
    }

    /** @return list<RecoveryCode> */
    public function recoveryCodes(): array
    {
        return $this->recoveryCodes;
    }

    /** @return list<string> */
    public function unusedRecoveryCodeHashes(): array
    {
        return array_values(array_map(
            static fn (RecoveryCode $code): string => $code->hash,
            array_filter($this->recoveryCodes, static fn (RecoveryCode $code): bool => ! $code->isUsed()),
        ));
    }

    public function consumeRecoveryCode(string $hash, DateTimeImmutable $at): self
    {
        $codes = $this->recoveryCodes;

        foreach ($codes as $index => $code) {
            if ($code->hash !== $hash || $code->isUsed()) {
                continue;
            }

            $codes[$index] = $code->markUsed($at);

            return $this->withTwoFactorSecrets($this->twoFactorSecret, $this->pendingTwoFactorSecret, $codes);
        }

        throw new RecoveryCodeNotFoundException;
    }

    /** @param list<RecoveryCode>|null $recoveryCodes */
    private function withTwoFactorSecrets(?string $secret, ?string $pendingSecret, ?array $recoveryCodes = null): self
    {
        return new self(
            $this->id,
            $this->email,
            $this->profile,
            $this->active,
            $this->transfer,
            $this->deletedAt,
            $this->verificationEmailSentAt,
            $this->passwordHash,
            $this->passwordTokenHash,
            $this->passwordTokenExpiresAt,
            $this->emailVerifiedAt,
            $this->emailConfirmationTokenHash,
            $this->emailConfirmationTokenExpiresAt,
            $secret,
            $pendingSecret,
            $recoveryCodes ?? $this->recoveryCodes,
        );
    }
}

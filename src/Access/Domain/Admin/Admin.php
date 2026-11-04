<?php

declare(strict_types=1);

namespace ValorePay\Access\Domain\Admin;

use DateTimeImmutable;
use ValorePay\Access\Domain\Admin\Exceptions\RecoveryCodeNotFoundException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorAlreadyEnabledException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotEnabledException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotStartedException;

final class Admin
{
    /** @var list<RecoveryCode> */
    private array $recoveryCodes = [];

    /** @param list<RecoveryCode> $recoveryCodes */
    public function __construct(
        private AdminId $id,
        private AdminProfile $profile,
        private string $passwordHash,
        private ?string $pendingTwoFactorSecret = null,
        private ?string $linkedTwoFactorSecret = null,
        array $recoveryCodes = [],
    ) {
        $this->recoveryCodes = $recoveryCodes;
    }

    public function id(): AdminId
    {
        return $this->id;
    }

    public function profile(): AdminProfile
    {
        return $this->profile;
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function startTwoFactorLinking(string $secret): void
    {
        if ($this->isTwoFactorEnabled()) {
            throw new TwoFactorAlreadyEnabledException;
        }

        $this->pendingTwoFactorSecret = $secret;
    }

    /** @param list<string> $recoveryCodeHashes */
    public function confirmTwoFactorLinking(array $recoveryCodeHashes): void
    {
        $this->linkedTwoFactorSecret = $this->pendingTwoFactorSecretToConfirm();
        $this->pendingTwoFactorSecret = null;
        $this->recoveryCodes = array_map(
            static fn (string $hash): RecoveryCode => new RecoveryCode($hash),
            $recoveryCodeHashes,
        );
    }

    /** @return list<string> */
    public function unusedRecoveryCodeHashes(): array
    {
        return array_values(array_map(
            static fn (RecoveryCode $code): string => $code->hash,
            array_filter($this->recoveryCodes, static fn (RecoveryCode $code): bool => ! $code->isUsed()),
        ));
    }

    public function consumeRecoveryCode(string $hash, DateTimeImmutable $at): void
    {
        foreach ($this->recoveryCodes as $index => $code) {
            if ($code->hash === $hash && ! $code->isUsed()) {
                $this->recoveryCodes[$index] = $code->markUsed($at);

                return;
            }
        }

        throw new RecoveryCodeNotFoundException;
    }

    /** @return list<RecoveryCode> */
    public function recoveryCodes(): array
    {
        return $this->recoveryCodes;
    }

    public function pendingTwoFactorSecretToConfirm(): string
    {
        if ($this->pendingTwoFactorSecret === null) {
            throw new TwoFactorNotStartedException;
        }

        return $this->pendingTwoFactorSecret;
    }

    public function pendingTwoFactorSecret(): ?string
    {
        return $this->pendingTwoFactorSecret;
    }

    public function isTwoFactorEnabled(): bool
    {
        return $this->linkedTwoFactorSecret !== null;
    }

    public function twoFactorSecret(): ?string
    {
        return $this->linkedTwoFactorSecret;
    }

    public function twoFactorSecretToVerify(): string
    {
        if ($this->linkedTwoFactorSecret === null) {
            throw new TwoFactorNotEnabledException;
        }

        return $this->linkedTwoFactorSecret;
    }
}

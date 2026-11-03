<?php

declare(strict_types=1);

namespace ValorePay\Access\Domain\Admin;

use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorAlreadyEnabledException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotEnabledException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotStartedException;

final class Admin
{
    public function __construct(
        private AdminId $id,
        private AdminProfile $profile,
        private string $passwordHash,
        private ?string $pendingTwoFactorSecret = null,
        private ?string $linkedTwoFactorSecret = null,
    ) {}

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

    public function confirmTwoFactorLinking(): void
    {
        $this->linkedTwoFactorSecret = $this->pendingTwoFactorSecretToConfirm();
        $this->pendingTwoFactorSecret = null;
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

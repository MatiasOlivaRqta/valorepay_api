<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\Cvu;

use DateTimeImmutable;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyActiveException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyInactiveException;

final readonly class Cvu
{
    private function __construct(
        private CvuId $id,
        private string $customerId,
        private Provider $provider,
        private CvuNumber $number,
        private ?Alias $alias,
        private int $balanceInCents,
        private bool $active,
        private ?DateTimeImmutable $createdAt,
    ) {}

    public static function open(CvuId $id, string $customerId, Provider $provider, CvuNumber $number): self
    {
        return new self($id, $customerId, $provider, $number, null, 0, true, null);
    }

    public static function restore(CvuState $state): self
    {
        return new self(
            $state->id,
            $state->customerId,
            $state->provider,
            $state->number,
            $state->alias,
            $state->balanceInCents,
            $state->active,
            $state->createdAt,
        );
    }

    public function assignAlias(Alias $alias): self
    {
        return new self(
            $this->id,
            $this->customerId,
            $this->provider,
            $this->number,
            $alias,
            $this->balanceInCents,
            $this->active,
            $this->createdAt,
        );
    }

    public function deactivate(): self
    {
        if (! $this->active) {
            throw new CvuAlreadyInactiveException;
        }

        return new self(
            $this->id,
            $this->customerId,
            $this->provider,
            $this->number,
            $this->alias,
            $this->balanceInCents,
            false,
            $this->createdAt,
        );
    }

    public function reactivate(): self
    {
        if ($this->active) {
            throw new CvuAlreadyActiveException;
        }

        return new self(
            $this->id,
            $this->customerId,
            $this->provider,
            $this->number,
            $this->alias,
            $this->balanceInCents,
            true,
            $this->createdAt,
        );
    }

    public function id(): CvuId
    {
        return $this->id;
    }

    public function customerId(): string
    {
        return $this->customerId;
    }

    public function provider(): Provider
    {
        return $this->provider;
    }

    public function number(): CvuNumber
    {
        return $this->number;
    }

    public function alias(): ?Alias
    {
        return $this->alias;
    }

    public function balanceInCents(): int
    {
        return $this->balanceInCents;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function createdAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }
}

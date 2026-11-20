<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\Cvu;

use DateTimeImmutable;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyActiveException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyClosedException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyInactiveException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuNotDeactivatedWithCustomerException;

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
        private ?DateTimeImmutable $closedAt,
        private bool $deactivatedWithCustomer = false,
    ) {}

    public static function open(CvuId $id, string $customerId, Provider $provider, CvuNumber $number): self
    {
        return new self($id, $customerId, $provider, $number, null, 0, true, null, null);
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
            $state->closedAt,
            $state->deactivatedWithCustomer,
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
            $this->closedAt,
            $this->deactivatedWithCustomer,
        );
    }

    public function deactivate(): self
    {
        if ($this->isClosed()) {
            throw new CvuAlreadyClosedException;
        }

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
            $this->closedAt,
        );
    }

    public function reactivate(): self
    {
        if ($this->isClosed()) {
            throw new CvuAlreadyClosedException;
        }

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
            $this->closedAt,
        );
    }

    public function deactivateWithCustomer(): self
    {
        $deactivated = $this->deactivate();

        return new self(
            $deactivated->id,
            $deactivated->customerId,
            $deactivated->provider,
            $deactivated->number,
            $deactivated->alias,
            $deactivated->balanceInCents,
            $deactivated->active,
            $deactivated->createdAt,
            $deactivated->closedAt,
            true,
        );
    }

    public function reactivateWithCustomer(): self
    {
        if (! $this->deactivatedWithCustomer) {
            throw new CvuNotDeactivatedWithCustomerException;
        }

        return $this->reactivate();
    }

    public function isDeactivatedWithCustomer(): bool
    {
        return $this->deactivatedWithCustomer;
    }

    public function close(DateTimeImmutable $at): self
    {
        if ($this->isClosed()) {
            throw new CvuAlreadyClosedException;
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
            $at,
        );
    }

    public function isClosed(): bool
    {
        return $this->closedAt !== null;
    }

    public function closedAt(): ?DateTimeImmutable
    {
        return $this->closedAt;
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

    public function debit(int $amountInCents): self
    {
        if ($amountInCents <= 0) {
            throw new Exceptions\InvalidAmountException;
        }

        if ($amountInCents > $this->balanceInCents) {
            throw new Exceptions\InsufficientBalanceException;
        }

        return $this->withBalance($this->balanceInCents - $amountInCents);
    }

    public function credit(int $amountInCents): self
    {
        if ($amountInCents <= 0 || $this->balanceInCents > PHP_INT_MAX - $amountInCents) {
            throw new Exceptions\InvalidAmountException;
        }

        return $this->withBalance($this->balanceInCents + $amountInCents);
    }

    private function withBalance(int $balanceInCents): self
    {
        return self::restore(new CvuState(
            $this->id, $this->customerId, $this->provider, $this->number,
            $this->alias, $balanceInCents, $this->active, $this->createdAt,
            $this->closedAt, $this->deactivatedWithCustomer,
        ));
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

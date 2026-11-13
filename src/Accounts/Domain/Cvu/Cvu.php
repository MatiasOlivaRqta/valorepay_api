<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\Cvu;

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
    ) {}

    public static function open(CvuId $id, string $customerId, Provider $provider, CvuNumber $number): self
    {
        return new self($id, $customerId, $provider, $number, null, 0, true);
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
}

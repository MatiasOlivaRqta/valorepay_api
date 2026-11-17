<?php

declare(strict_types=1);

namespace Tests\Fakes\Fees;

use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeFilters;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeePage;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;
use ValorePay\Fees\Domain\Fee\FeeType;

final class FakeFeeRepository implements FeeRepositoryInterface
{
    public const NEXT_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e33';

    /** @var list<Fee> */
    public array $saved = [];

    public function nextId(): FeeId
    {
        return new FeeId(self::NEXT_ID);
    }

    public function save(Fee $fee): void
    {
        $this->saved[] = $fee;
    }

    public function existsActive(?string $customerId, FeeType $type, FeeMethod $method, ?string $cvuId = null, ?FeeId $excluding = null): bool
    {
        foreach ($this->saved as $fee) {
            if ($excluding !== null && $fee->id()->value === $excluding->value) {
                continue;
            }

            if ($fee->isActive() && $fee->customerId() === $customerId && $fee->cvuId() === $cvuId
                && $fee->terms()->type === $type && $fee->terms()->method === $method) {
                return true;
            }
        }

        return false;
    }

    public function findById(FeeId $id): ?Fee
    {
        foreach ($this->saved as $fee) {
            if ($fee->id()->value === $id->value) {
                return $fee;
            }
        }

        return null;
    }

    public function activeForCustomer(string $customerId): array
    {
        return $this->distinct(fn (Fee $fee): bool => $fee->customerId() === $customerId && $fee->isActive());
    }

    public function deactivatedWithCustomer(string $customerId): array
    {
        return $this->distinct(fn (Fee $fee): bool => $fee->customerId() === $customerId && $fee->isDeactivatedWithCustomer());
    }

    /**
     * @param  callable(Fee): bool  $matches
     * @return list<Fee>
     */
    private function distinct(callable $matches): array
    {
        $fees = [];
        foreach ($this->saved as $fee) {
            if ($matches($fee)) {
                $fees[$fee->id()->value] = $fee;
            }
        }

        return array_values($fees);
    }

    public function paginate(int $page, int $perPage, FeeFilters $filters): FeePage
    {
        return new FeePage($this->saved, $page, $perPage, count($this->saved), 1);
    }
}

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

final class FeeRepositoryThatMissesActiveFees implements FeeRepositoryInterface
{
    public function __construct(private readonly FeeRepositoryInterface $fees) {}

    public function nextId(): FeeId
    {
        return $this->fees->nextId();
    }

    public function findById(FeeId $id): ?Fee
    {
        return $this->fees->findById($id);
    }

    public function save(Fee $fee): void
    {
        $this->fees->save($fee);
    }

    public function existsActive(?string $customerId, FeeType $type, FeeMethod $method, ?string $cvuId = null, ?FeeId $excluding = null): bool
    {
        return false;
    }

    public function activeForCustomer(string $customerId): array
    {
        return $this->fees->activeForCustomer($customerId);
    }

    public function deactivatedWithCustomer(string $customerId): array
    {
        return $this->fees->deactivatedWithCustomer($customerId);
    }

    public function paginate(int $page, int $perPage, FeeFilters $filters): FeePage
    {
        return $this->fees->paginate($page, $perPage, $filters);
    }
}

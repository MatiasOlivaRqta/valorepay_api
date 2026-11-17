<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee;

interface FeeRepositoryInterface
{
    public function nextId(): FeeId;

    public function findById(FeeId $id): ?Fee;

    public function save(Fee $fee): void;

    /** @return list<Fee> */
    public function activeForCustomer(string $customerId): array;

    /** @return list<Fee> */
    public function deactivatedWithCustomer(string $customerId): array;

    public function existsActive(?string $customerId, FeeType $type, FeeMethod $method, ?string $cvuId = null, ?FeeId $excluding = null): bool;

    public function paginate(int $page, int $perPage, FeeFilters $filters): FeePage;
}

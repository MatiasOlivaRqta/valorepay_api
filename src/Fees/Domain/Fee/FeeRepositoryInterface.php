<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee;

interface FeeRepositoryInterface
{
    public function nextId(): FeeId;

    public function findById(FeeId $id): ?Fee;

    public function save(Fee $fee): void;

    public function existsActive(?string $customerId, FeeType $type, FeeMethod $method): bool;

    public function paginate(int $page, int $perPage, FeeFilters $filters): FeePage;
}

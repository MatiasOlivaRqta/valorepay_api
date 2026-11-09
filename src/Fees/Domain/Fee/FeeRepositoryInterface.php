<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee;

interface FeeRepositoryInterface
{
    public function nextId(): FeeId;

    public function save(Fee $fee): void;

    public function existsActiveDefault(FeeType $type, FeeMethod $method): bool;
}

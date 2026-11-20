<?php

declare(strict_types=1);

namespace ValorePay\Payments\Domain\Transfer;

interface TransferRepositoryInterface
{
    public function findByIdempotencyKey(string $customerId, string $key): ?Transfer;

    public function add(Transfer $transfer): void;

    public function save(Transfer $transfer): void;
}

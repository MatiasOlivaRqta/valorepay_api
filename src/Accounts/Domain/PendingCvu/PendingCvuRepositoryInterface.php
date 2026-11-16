<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\PendingCvu;

interface PendingCvuRepositoryInterface
{
    public function save(PendingCvu $pendingCvu): void;

    public function findByCustomer(string $customerId): ?PendingCvu;

    public function deleteForCustomer(string $customerId): void;
}

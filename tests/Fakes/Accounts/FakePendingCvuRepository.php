<?php

declare(strict_types=1);

namespace Tests\Fakes\Accounts;

use ValorePay\Accounts\Domain\PendingCvu\PendingCvu;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvuRepositoryInterface;

final class FakePendingCvuRepository implements PendingCvuRepositoryInterface
{
    /** @var array<string, PendingCvu> */
    public array $pendingCvus = [];

    public function save(PendingCvu $pendingCvu): void
    {
        $this->pendingCvus[$pendingCvu->customerId()] = $pendingCvu;
    }

    public function findByCustomer(string $customerId): ?PendingCvu
    {
        return $this->pendingCvus[$customerId] ?? null;
    }

    public function deleteForCustomer(string $customerId): void
    {
        unset($this->pendingCvus[$customerId]);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\CustomerDeactivationLockInterface;

final class FakeCustomerDeactivationLock implements CustomerDeactivationLockInterface
{
    public bool $heldByOther = false;

    /** @var list<string> */
    public array $acquired = [];

    /** @var list<string> */
    public array $released = [];

    public function acquire(string $customerId): bool
    {
        if ($this->heldByOther) {
            return false;
        }

        $this->acquired[] = $customerId;

        return true;
    }

    public function release(string $customerId): void
    {
        $this->released[] = $customerId;
    }
}

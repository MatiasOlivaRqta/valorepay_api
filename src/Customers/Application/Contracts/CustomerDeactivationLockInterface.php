<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface CustomerDeactivationLockInterface
{
    public function acquire(string $customerId): bool;

    public function release(string $customerId): void;
}

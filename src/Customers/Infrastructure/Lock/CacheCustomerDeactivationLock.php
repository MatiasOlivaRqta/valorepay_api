<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Lock;

use Illuminate\Contracts\Cache\LockProvider;
use ValorePay\Customers\Application\Contracts\CustomerDeactivationLockInterface;

final class CacheCustomerDeactivationLock implements CustomerDeactivationLockInterface
{
    public function __construct(private readonly LockProvider $cache) {}

    public function acquire(string $customerId): bool
    {
        return $this->cache->lock('customer-deactivation:'.$customerId, 60)->get();
    }

    public function release(string $customerId): void
    {
        $this->cache->lock('customer-deactivation:'.$customerId, 60)->forceRelease();
    }
}

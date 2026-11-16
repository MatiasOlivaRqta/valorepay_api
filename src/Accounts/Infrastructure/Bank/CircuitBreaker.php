<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Bank;

use Illuminate\Contracts\Cache\Repository;

final class CircuitBreaker
{
    public function __construct(
        private readonly Repository $cache,
        private readonly int $failureThreshold,
        private readonly int $openSeconds,
    ) {}

    public function isOpen(string $bank): bool
    {
        return $this->cache->has('banks:'.$bank.':open');
    }

    public function recordFailure(string $bank): void
    {
        $key = 'banks:'.$bank.':failures';
        $this->cache->add($key, 0);

        if ($this->cache->increment($key) >= $this->failureThreshold) {
            $this->cache->put('banks:'.$bank.':open', true, $this->openSeconds);
        }
    }

    public function recordSuccess(string $bank): void
    {
        $this->cache->forget('banks:'.$bank.':failures');
        $this->cache->forget('banks:'.$bank.':open');
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Persistence;

use Closure;
use Illuminate\Database\ConnectionInterface;
use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;

final class LaravelTransactionManager implements TransactionManagerInterface
{
    public function __construct(
        private readonly ConnectionInterface $connection,
    ) {}

    public function run(callable $operation): mixed
    {
        return $this->connection->transaction(Closure::fromCallable($operation));
    }
}

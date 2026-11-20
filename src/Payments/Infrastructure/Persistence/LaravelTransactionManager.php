<?php

declare(strict_types=1);

namespace ValorePay\Payments\Infrastructure\Persistence;

use Closure;
use Illuminate\Support\Facades\DB;
use ValorePay\Payments\Application\Contracts\TransactionManagerInterface;

final class LaravelTransactionManager implements TransactionManagerInterface
{
    public function run(callable $operation): mixed
    {
        return DB::transaction(Closure::fromCallable($operation));
    }
}

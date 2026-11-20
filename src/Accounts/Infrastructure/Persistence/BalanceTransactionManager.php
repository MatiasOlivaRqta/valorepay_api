<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Persistence;

use Closure;
use Illuminate\Support\Facades\DB;
use ValorePay\Accounts\Application\Contracts\BalanceTransactionManagerInterface;

final class BalanceTransactionManager implements BalanceTransactionManagerInterface
{
    public function run(callable $operation): void
    {
        DB::transaction(Closure::fromCallable($operation));
    }
}

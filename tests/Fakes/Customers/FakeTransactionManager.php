<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;

final class FakeTransactionManager implements TransactionManagerInterface
{
    public bool $inTransaction = false;

    public int $runs = 0;

    public function run(callable $operation): mixed
    {
        $this->runs++;
        $this->inTransaction = true;

        try {
            return $operation();
        } finally {
            $this->inTransaction = false;
        }
    }
}

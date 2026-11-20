<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\Contracts;

interface BalanceTransactionManagerInterface
{
    /** @param  callable(): void  $operation */
    public function run(callable $operation): void;
}

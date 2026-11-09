<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface CustomerFeesInterface
{
    public function deactivateFor(CustomerFeesChange $change): void;

    public function reactivateFor(CustomerFeesChange $change): void;
}

<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface CustomerAccountsInterface
{
    public function openFor(CustomerAccountRequest $request): void;
}

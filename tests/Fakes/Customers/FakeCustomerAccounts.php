<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\CustomerAccountRequest;
use ValorePay\Customers\Application\Contracts\CustomerAccountsInterface;

final class FakeCustomerAccounts implements CustomerAccountsInterface
{
    /** @var list<CustomerAccountRequest> */
    public array $requests = [];

    public function openFor(CustomerAccountRequest $request): void
    {
        $this->requests[] = $request;
    }
}

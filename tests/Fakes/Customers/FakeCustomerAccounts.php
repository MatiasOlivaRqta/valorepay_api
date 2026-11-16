<?php

declare(strict_types=1);

namespace Tests\Fakes\Customers;

use ValorePay\Customers\Application\Contracts\CustomerAccountRequest;
use ValorePay\Customers\Application\Contracts\CustomerAccountsInterface;
use ValorePay\Customers\Application\Contracts\CustomerCvusChange;

final class FakeCustomerAccounts implements CustomerAccountsInterface
{
    /** @var list<CustomerAccountRequest> */
    public array $requests = [];

    /** @var list<CustomerCvusChange> */
    public array $deactivatedCvus = [];

    /** @var list<CustomerCvusChange> */
    public array $closedCvus = [];

    public function openFor(CustomerAccountRequest $request): void
    {
        $this->requests[] = $request;
    }

    public function deactivateCvusFor(CustomerCvusChange $change): void
    {
        $this->deactivatedCvus[] = $change;
    }

    public function closeCvusFor(CustomerCvusChange $change): void
    {
        $this->closedCvus[] = $change;
    }
}

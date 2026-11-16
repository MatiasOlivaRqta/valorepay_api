<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\Contracts;

interface CustomerAccountsInterface
{
    public function openFor(CustomerAccountRequest $request): void;

    public function deactivateCvusFor(CustomerCvusChange $change): void;

    public function closeCvusFor(CustomerCvusChange $change): void;

    public function reactivateCvusFor(CustomerCvusChange $change): void;
}

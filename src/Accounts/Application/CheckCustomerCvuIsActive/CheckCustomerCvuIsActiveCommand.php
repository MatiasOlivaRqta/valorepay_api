<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\CheckCustomerCvuIsActive;

final readonly class CheckCustomerCvuIsActiveCommand
{
    public function __construct(public string $customerId, public string $cvuId) {}
}

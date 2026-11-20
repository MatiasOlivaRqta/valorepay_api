<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ConfirmCustomerTwoFactorCode;

final readonly class ConfirmCustomerTwoFactorCodeCommand
{
    public function __construct(public string $customerId, public string $code) {}
}

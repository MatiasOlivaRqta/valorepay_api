<?php

declare(strict_types=1);

namespace ValorePay\Payments\Infrastructure\Customers;

use ValorePay\Customers\Application\ConfirmCustomerTwoFactorCode\ConfirmCustomerTwoFactorCodeCommand;
use ValorePay\Customers\Application\ConfirmCustomerTwoFactorCode\ConfirmCustomerTwoFactorCodeHandler;
use ValorePay\Payments\Application\Contracts\TwoFactorConfirmationInterface;

final class TwoFactorConfirmation implements TwoFactorConfirmationInterface
{
    public function __construct(private readonly ConfirmCustomerTwoFactorCodeHandler $handler) {}

    public function confirm(string $customerId, string $code): void
    {
        $this->handler->handle(new ConfirmCustomerTwoFactorCodeCommand($customerId, $code));
    }
}

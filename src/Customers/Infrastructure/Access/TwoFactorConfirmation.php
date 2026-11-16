<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Access;

use ValorePay\Access\Application\ConfirmTwoFactorCode\ConfirmTwoFactorCodeCommand;
use ValorePay\Access\Application\ConfirmTwoFactorCode\ConfirmTwoFactorCodeHandler;
use ValorePay\Customers\Application\Contracts\TwoFactorConfirmationInterface;

final class TwoFactorConfirmation implements TwoFactorConfirmationInterface
{
    public function __construct(private readonly ConfirmTwoFactorCodeHandler $handler) {}

    public function confirm(string $adminId, string $code): void
    {
        $this->handler->handle(new ConfirmTwoFactorCodeCommand($adminId, $code));
    }
}

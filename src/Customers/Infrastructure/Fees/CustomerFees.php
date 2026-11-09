<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Fees;

use ValorePay\Customers\Application\Contracts\CustomerFeesChange;
use ValorePay\Customers\Application\Contracts\CustomerFeesInterface;
use ValorePay\Fees\Application\DeactivateCustomerFees\DeactivateCustomerFeesCommand;
use ValorePay\Fees\Application\DeactivateCustomerFees\DeactivateCustomerFeesHandler;
use ValorePay\Fees\Application\ReactivateCustomerFees\ReactivateCustomerFeesCommand;
use ValorePay\Fees\Application\ReactivateCustomerFees\ReactivateCustomerFeesHandler;

final class CustomerFees implements CustomerFeesInterface
{
    public function __construct(
        private readonly DeactivateCustomerFeesHandler $deactivateHandler,
        private readonly ReactivateCustomerFeesHandler $reactivateHandler,
    ) {}

    public function deactivateFor(CustomerFeesChange $change): void
    {
        $this->deactivateHandler->handle(new DeactivateCustomerFeesCommand(
            $change->customerId,
            $change->adminId,
            $change->ipAddress,
        ));
    }

    public function reactivateFor(CustomerFeesChange $change): void
    {
        $this->reactivateHandler->handle(new ReactivateCustomerFeesCommand(
            $change->customerId,
            $change->adminId,
            $change->ipAddress,
        ));
    }
}

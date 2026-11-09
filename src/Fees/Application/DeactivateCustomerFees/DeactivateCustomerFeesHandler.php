<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\DeactivateCustomerFees;

use ValorePay\Fees\Application\Contracts\FeeAuditTrailInterface;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;

final class DeactivateCustomerFeesHandler
{
    public function __construct(
        private readonly FeeRepositoryInterface $fees,
        private readonly FeeAuditTrailInterface $audit,
    ) {}

    public function handle(DeactivateCustomerFeesCommand $command): void
    {
        foreach ($this->fees->activeForCustomer($command->customerId) as $fee) {
            $before = clone $fee;
            $fee->deactivateWithCustomer();
            $this->fees->save($fee);
            $this->audit->recordFeeDeactivatedWithCustomer($command->adminId, $command->ipAddress, $before, $fee);
        }
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\ReactivateCustomerFees;

use ValorePay\Fees\Application\Contracts\FeeAuditTrailInterface;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;

final class ReactivateCustomerFeesHandler
{
    public function __construct(
        private readonly FeeRepositoryInterface $fees,
        private readonly FeeAuditTrailInterface $audit,
    ) {}

    public function handle(ReactivateCustomerFeesCommand $command): void
    {
        foreach ($this->fees->deactivatedWithCustomer($command->customerId) as $fee) {
            $before = clone $fee;
            $fee->reactivateWithCustomer();
            $this->fees->save($fee);
            $this->audit->recordFeeReactivatedWithCustomer($command->adminId, $command->ipAddress, $before, $fee);
        }
    }
}

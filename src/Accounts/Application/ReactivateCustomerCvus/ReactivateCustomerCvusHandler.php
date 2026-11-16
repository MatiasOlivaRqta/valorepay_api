<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\ReactivateCustomerCvus;

use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;

final class ReactivateCustomerCvusHandler
{
    public function __construct(
        private readonly CvuRepositoryInterface $cvus,
        private readonly CvuAuditTrailInterface $audit,
    ) {}

    public function handle(ReactivateCustomerCvusCommand $command): void
    {
        foreach ($this->cvus->findDeactivatedWithCustomer($command->customerId) as $cvu) {
            $changed = $cvu->reactivateWithCustomer();
            $this->cvus->save($changed);
            $this->audit->recordCvuReactivated($command->adminId, $command->ipAddress, $changed);
        }
    }
}

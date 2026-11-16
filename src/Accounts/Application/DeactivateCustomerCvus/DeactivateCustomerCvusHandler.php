<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\DeactivateCustomerCvus;

use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;

final class DeactivateCustomerCvusHandler
{
    public function __construct(
        private readonly CvuRepositoryInterface $cvus,
        private readonly CvuAuditTrailInterface $audit,
    ) {}

    public function handle(DeactivateCustomerCvusCommand $command): void
    {
        foreach ($this->cvus->findOpenForCustomer($command->customerId) as $cvu) {
            if ($cvu->isClosed() || ! $cvu->isActive()) {
                continue;
            }

            $changed = $cvu->deactivateWithCustomer();
            $this->cvus->save($changed);
            $this->audit->recordCvuDeactivated($command->adminId, $command->ipAddress, $changed);
        }
    }
}

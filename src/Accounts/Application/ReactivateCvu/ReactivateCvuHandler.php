<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\ReactivateCvu;

use ValorePay\Accounts\Application\Contracts\CustomerDirectoryInterface;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\Exceptions\CustomerDeactivatedException;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;

final class ReactivateCvuHandler
{
    public function __construct(
        private readonly CvuRepositoryInterface $cvus,
        private readonly CustomerDirectoryInterface $customers,
        private readonly CvuAuditTrailInterface $audit,
    ) {}

    public function handle(ReactivateCvuCommand $command): Cvu
    {
        $cvu = $this->cvus->findForCustomer($command->customerId, new CvuId($command->cvuId)) ?? throw new CvuNotFoundException;

        if ($this->customers->isDeactivated($command->customerId)) {
            throw new CustomerDeactivatedException;
        }

        $changed = $cvu->reactivate();
        $this->cvus->save($changed);
        $this->audit->recordCvuReactivated($command->adminId, $command->ipAddress, $changed);

        return $changed;
    }
}

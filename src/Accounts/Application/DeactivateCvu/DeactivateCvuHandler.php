<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\DeactivateCvu;

use ValorePay\Accounts\Application\Contracts\CustomerDirectoryInterface;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\Contracts\TwoFactorConfirmationInterface;
use ValorePay\Accounts\Application\Exceptions\CustomerDeactivatedException;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;

final class DeactivateCvuHandler
{
    public function __construct(
        private readonly CvuRepositoryInterface $cvus,
        private readonly CustomerDirectoryInterface $customers,
        private readonly TwoFactorConfirmationInterface $confirmation,
        private readonly CvuAuditTrailInterface $audit,
    ) {}

    public function handle(DeactivateCvuCommand $command): Cvu
    {
        $cvu = $this->cvus->findForCustomer($command->customerId, new CvuId($command->cvuId)) ?? throw new CvuNotFoundException;

        if ($this->customers->isDeactivated($command->customerId)) {
            throw new CustomerDeactivatedException;
        }

        $this->confirmation->confirm($command->adminId, $command->code);

        $changed = $cvu->deactivate();
        $this->cvus->save($changed);
        $this->audit->recordCvuDeactivated($command->adminId, $command->ipAddress, $changed);

        return $changed;
    }
}

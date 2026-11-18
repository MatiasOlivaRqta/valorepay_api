<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\RequestCustomerCvu;

use LogicException;
use ValorePay\Accounts\Application\Contracts\CustomerDirectoryInterface;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\Exceptions\CustomerNotActiveException;
use ValorePay\Accounts\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Accounts\Application\Exceptions\CustomerWithoutTaxIdException;
use ValorePay\Accounts\Application\OpenCustomerCvu\OpenCustomerCvuCommand;
use ValorePay\Accounts\Application\OpenCustomerCvu\OpenCustomerCvuHandler;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvuRepositoryInterface;

final class RequestCustomerCvuHandler
{
    public function __construct(
        private readonly CustomerDirectoryInterface $customers,
        private readonly OpenCustomerCvuHandler $openCvu,
        private readonly CvuAuditTrailInterface $audit,
        private readonly PendingCvuRepositoryInterface $pendingCvus,
    ) {}

    public function handle(RequestCustomerCvuCommand $command): Cvu
    {
        $holder = $this->customers->accountHolder($command->customerId) ?? throw new CustomerNotFoundException;

        if (! $holder->active) {
            throw new CustomerNotActiveException;
        }

        if ($holder->newCvu === null) {
            throw new CustomerWithoutTaxIdException;
        }

        $cvu = $this->openCvu->handle(new OpenCustomerCvuCommand(
            $command->customerId,
            $holder->newCvu,
            $command->alias === null || $command->alias === '' ? null : new Alias($command->alias),
            onlyFirst: false,
        )) ?? throw new LogicException('CVU opening was unexpectedly skipped.');
        $this->pendingCvus->deleteForCustomer($command->customerId);
        $this->audit->recordCvuOpened($command->adminId, $command->ipAddress, $cvu);

        return $cvu;
    }
}

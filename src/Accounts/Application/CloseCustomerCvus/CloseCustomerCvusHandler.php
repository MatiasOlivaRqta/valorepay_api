<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\CloseCustomerCvus;

use DateTimeImmutable;
use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;

final class CloseCustomerCvusHandler
{
    public function __construct(
        private readonly CvuRepositoryInterface $cvus,
        private readonly BankGatewayInterface $bank,
        private readonly CvuAuditTrailInterface $audit,
    ) {}

    public function handle(CloseCustomerCvusCommand $command): void
    {
        foreach ($this->cvus->findOpenForCustomer($command->customerId) as $cvu) {
            if ($cvu->isClosed()) {
                continue;
            }

            $this->bank->closeCvu($cvu->provider(), $cvu->number());
            $changed = $cvu->close(new DateTimeImmutable);
            $this->cvus->save($changed);
            $this->audit->recordCvuClosed($command->adminId, $command->ipAddress, $changed);
        }
    }
}

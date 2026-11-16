<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\CloseCvu;

use DateTimeImmutable;
use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\Contracts\TwoFactorConfirmationInterface;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyClosedException;

final class CloseCvuHandler
{
    public function __construct(
        private readonly CvuRepositoryInterface $cvus,
        private readonly BankGatewayInterface $bank,
        private readonly TwoFactorConfirmationInterface $confirmation,
        private readonly CvuAuditTrailInterface $audit,
    ) {}

    public function handle(CloseCvuCommand $command): Cvu
    {
        $cvu = $this->cvus->findForCustomer($command->customerId, new CvuId($command->cvuId)) ?? throw new CvuNotFoundException;

        if ($cvu->isClosed()) {
            throw new CvuAlreadyClosedException;
        }

        $this->confirmation->confirm($command->adminId, $command->code);
        $this->bank->closeCvu($cvu->provider(), $cvu->number());

        $changed = $cvu->close(new DateTimeImmutable);
        $this->cvus->save($changed);
        $this->audit->recordCvuClosed($command->adminId, $command->ipAddress, $changed);

        return $changed;
    }
}

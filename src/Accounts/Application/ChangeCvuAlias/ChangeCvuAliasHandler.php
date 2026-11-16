<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\ChangeCvuAlias;

use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Domain\Cvu\Alias;
use ValorePay\Accounts\Domain\Cvu\Cvu;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;

final class ChangeCvuAliasHandler
{
    public function __construct(
        private readonly CvuRepositoryInterface $cvus,
        private readonly BankGatewayInterface $bank,
        private readonly CvuAuditTrailInterface $audit,
    ) {}

    public function handle(ChangeCvuAliasCommand $command): Cvu
    {
        $cvu = $this->findCvu($command->customerId, $command->cvuId);
        $alias = new Alias($command->alias);
        $this->bank->assignAlias($cvu->provider(), $cvu->number(), $alias);

        $changed = $cvu->assignAlias($alias);
        $this->cvus->save($changed);
        $this->audit->recordCvuAliasChanged($command->adminId, $command->ipAddress, $cvu->alias(), $changed);

        return $changed;
    }

    private function findCvu(string $customerId, string $cvuId): Cvu
    {
        return $this->cvus->findForCustomer($customerId, new CvuId($cvuId)) ?? throw new CvuNotFoundException;
    }
}

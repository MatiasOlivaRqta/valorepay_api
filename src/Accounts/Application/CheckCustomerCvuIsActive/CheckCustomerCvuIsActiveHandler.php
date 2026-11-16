<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\CheckCustomerCvuIsActive;

use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;

final class CheckCustomerCvuIsActiveHandler
{
    public function __construct(private readonly CvuRepositoryInterface $cvus) {}

    public function handle(CheckCustomerCvuIsActiveCommand $command): bool
    {
        $cvu = $this->cvus->findForCustomer($command->customerId, new CvuId($command->cvuId));

        return $cvu !== null && $cvu->isActive() && ! $cvu->isClosed();
    }
}

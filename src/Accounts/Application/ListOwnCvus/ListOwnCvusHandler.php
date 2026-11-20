<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\ListOwnCvus;

use ValorePay\Accounts\Domain\Cvu\CvuFilters;
use ValorePay\Accounts\Domain\Cvu\CvuPage;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;

final class ListOwnCvusHandler
{
    public function __construct(private readonly CvuRepositoryInterface $cvus) {}

    public function handle(ListOwnCvusCommand $command): CvuPage
    {
        return $this->cvus->paginateForCustomer(
            new CvuFilters($command->customerId, active: true),
            $command->page,
            $command->perPage,
        );
    }
}

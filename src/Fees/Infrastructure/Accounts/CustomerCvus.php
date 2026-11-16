<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Accounts;

use ValorePay\Accounts\Application\CheckCustomerCvuIsActive\CheckCustomerCvuIsActiveCommand;
use ValorePay\Accounts\Application\CheckCustomerCvuIsActive\CheckCustomerCvuIsActiveHandler;
use ValorePay\Accounts\Application\FindCvuNumbers\FindCvuNumbersCommand;
use ValorePay\Accounts\Application\FindCvuNumbers\FindCvuNumbersHandler;
use ValorePay\Fees\Application\Contracts\CustomerCvusInterface;

final class CustomerCvus implements CustomerCvusInterface
{
    public function __construct(
        private readonly CheckCustomerCvuIsActiveHandler $checkActive,
        private readonly FindCvuNumbersHandler $findNumbers,
    ) {}

    public function isActiveForCustomer(string $customerId, string $cvuId): bool
    {
        return $this->checkActive->handle(new CheckCustomerCvuIsActiveCommand($customerId, $cvuId));
    }

    /**
     * @param  list<string>  $cvuIds
     * @return array<string, string>
     */
    public function numbersByIds(array $cvuIds): array
    {
        return $this->findNumbers->handle(new FindCvuNumbersCommand($cvuIds));
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\ListCustomerFees;

use ValorePay\Fees\Application\Contracts\CustomerStatusInterface;
use ValorePay\Fees\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Fees\Application\ListFees\FeeListPage;
use ValorePay\Fees\Application\ListFees\ListFeesCommand;
use ValorePay\Fees\Application\ListFees\ListFeesHandler;
use ValorePay\Fees\Domain\Fee\FeeFilters;

final class ListCustomerFeesHandler
{
    public function __construct(
        private readonly ListFeesHandler $listFees,
        private readonly CustomerStatusInterface $customers,
    ) {}

    public function handle(ListCustomerFeesCommand $command): FeeListPage
    {
        if (! $this->customers->exists($command->customerId)) {
            throw new CustomerNotFoundException;
        }

        return $this->listFees->handle(new ListFeesCommand(
            $command->page,
            $command->perPage,
            new FeeFilters(
                $command->customerId,
                $command->type,
                $command->method,
                $command->active,
                $command->cvuId,
                includeDefaults: true,
            ),
        ));
    }
}

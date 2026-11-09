<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\ListFees;

use ValorePay\Fees\Application\Contracts\CustomerEmailsInterface;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;

final class ListFeesHandler
{
    public function __construct(
        private readonly FeeRepositoryInterface $fees,
        private readonly CustomerEmailsInterface $customerEmails,
    ) {}

    public function handle(ListFeesCommand $command): FeeListPage
    {
        $page = $this->fees->paginate($command->page, $command->perPage, $command->filters);
        $customerIds = [];

        foreach ($page->fees as $fee) {
            if ($fee->customerId() !== null) {
                $customerIds[] = $fee->customerId();
            }
        }

        $customerIds = array_values(array_unique($customerIds));
        $emails = $customerIds === [] ? [] : $this->customerEmails->emailsByIds($customerIds);

        return new FeeListPage(
            array_map(
                fn (Fee $fee): FeeListItem => new FeeListItem(
                    $fee,
                    $fee->customerId() === null ? null : ($emails[$fee->customerId()] ?? null),
                ),
                $page->fees,
            ),
            $page->page,
            $page->perPage,
            $page->total,
            $page->lastPage,
        );
    }
}

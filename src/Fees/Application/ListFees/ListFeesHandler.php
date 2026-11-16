<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\ListFees;

use ValorePay\Fees\Application\Contracts\CustomerCvusInterface;
use ValorePay\Fees\Application\Contracts\CustomerEmailsInterface;
use ValorePay\Fees\Application\Contracts\CustomerStatusInterface;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;

final class ListFeesHandler
{
    public function __construct(
        private readonly FeeRepositoryInterface $fees,
        private readonly CustomerEmailsInterface $customerEmails,
        private readonly CustomerStatusInterface $customers,
        private readonly CustomerCvusInterface $customerCvus,
    ) {}

    public function handle(ListFeesCommand $command): FeeListPage
    {
        $page = $this->fees->paginate($command->page, $command->perPage, $command->filters);
        $customerIds = [];
        $cvuIds = [];

        foreach ($page->fees as $fee) {
            if ($fee->cvuId() !== null) {
                $cvuIds[] = $fee->cvuId();
            }

            if ($fee->customerId() !== null) {
                $customerIds[] = $fee->customerId();
            }
        }

        $customerIds = array_values(array_unique($customerIds));
        $emails = $customerIds === [] ? [] : $this->customerEmails->emailsByIds($customerIds);
        $activeIds = $customerIds === [] ? [] : $this->customers->activeIds($customerIds);
        $cvuIds = array_values(array_unique($cvuIds));
        $numbers = $cvuIds === [] ? [] : $this->customerCvus->numbersByIds($cvuIds);

        return new FeeListPage(
            array_map(
                fn (Fee $fee): FeeListItem => new FeeListItem(
                    $fee,
                    $fee->customerId() === null ? null : ($emails[$fee->customerId()] ?? null),
                    $fee->customerId() === null ? null : in_array($fee->customerId(), $activeIds, true),
                    $fee->cvuId() === null ? null : ($numbers[$fee->cvuId()] ?? null),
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

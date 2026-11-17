<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\GetFee;

use ValorePay\Fees\Application\Contracts\CustomerCvusInterface;
use ValorePay\Fees\Application\Contracts\CustomerEmailsInterface;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Application\ListFees\FeeListItem;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;

final class GetFeeHandler
{
    public function __construct(
        private readonly FeeRepositoryInterface $fees,
        private readonly CustomerEmailsInterface $customerEmails,
        private readonly CustomerCvusInterface $customerCvus,
    ) {}

    public function handle(GetFeeCommand $command): FeeListItem
    {
        $fee = $this->fees->findById(new FeeId($command->feeId)) ?? throw new FeeNotFoundException;
        $customerId = $fee->customerId();
        $emails = $customerId === null ? [] : $this->customerEmails->emailsByIds([$customerId]);
        $cvuId = $fee->cvuId();
        $numbers = $cvuId === null ? [] : $this->customerCvus->numbersByIds([$cvuId]);

        return new FeeListItem(
            $fee,
            $customerId === null ? null : ($emails[$customerId] ?? null),
            null,
            $cvuId === null ? null : ($numbers[$cvuId] ?? null),
        );
    }
}

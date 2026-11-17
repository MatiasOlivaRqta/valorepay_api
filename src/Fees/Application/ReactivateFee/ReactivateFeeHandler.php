<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\ReactivateFee;

use ValorePay\Fees\Application\Contracts\CustomerCvusInterface;
use ValorePay\Fees\Application\Contracts\CustomerStatusInterface;
use ValorePay\Fees\Application\Contracts\FeeAuditTrailInterface;
use ValorePay\Fees\Application\Exceptions\ActiveFeeAlreadyExistsException;
use ValorePay\Fees\Application\Exceptions\CustomerNotEligibleException;
use ValorePay\Fees\Application\Exceptions\CvuNotAvailableForFeeException;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyActiveException;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;

final class ReactivateFeeHandler
{
    public function __construct(
        private readonly FeeRepositoryInterface $fees,
        private readonly FeeAuditTrailInterface $audit,
        private readonly CustomerStatusInterface $customers,
        private readonly CustomerCvusInterface $customerCvus,
    ) {}

    public function handle(ReactivateFeeCommand $command): Fee
    {
        $fee = $this->fees->findById(new FeeId($command->feeId)) ?? throw new FeeNotFoundException;

        if ($fee->isActive()) {
            throw new FeeAlreadyActiveException;
        }

        if ($fee->customerId() !== null && ! $this->customers->isActive($fee->customerId())) {
            throw new CustomerNotEligibleException;
        }

        if ($fee->cvuId() !== null && ($fee->customerId() === null || ! $this->customerCvus->isActiveForCustomer($fee->customerId(), $fee->cvuId()))) {
            throw new CvuNotAvailableForFeeException;
        }

        if ($this->fees->existsActive($fee->customerId(), $fee->terms()->type, $fee->terms()->method, $fee->cvuId())) {
            throw new ActiveFeeAlreadyExistsException;
        }

        $before = clone $fee;
        $fee->reactivate();
        $this->fees->save($fee);
        $this->audit->recordFeeReactivated($command->adminId, $command->ipAddress, $before, $fee);

        return $fee;
    }
}

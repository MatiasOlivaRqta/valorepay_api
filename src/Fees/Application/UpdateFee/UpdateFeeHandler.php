<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\UpdateFee;

use ValorePay\Fees\Application\Contracts\CustomerCvusInterface;
use ValorePay\Fees\Application\Contracts\CustomerStatusInterface;
use ValorePay\Fees\Application\Contracts\FeeAuditTrailInterface;
use ValorePay\Fees\Application\Contracts\TwoFactorConfirmationInterface;
use ValorePay\Fees\Application\Exceptions\ActiveFeeAlreadyExistsException;
use ValorePay\Fees\Application\Exceptions\CustomerNotEligibleException;
use ValorePay\Fees\Application\Exceptions\CvuNotAvailableForFeeException;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;

final class UpdateFeeHandler
{
    public function __construct(
        private readonly FeeRepositoryInterface $fees,
        private readonly FeeAuditTrailInterface $audit,
        private readonly TwoFactorConfirmationInterface $confirmation,
        private readonly CustomerStatusInterface $customers,
        private readonly CustomerCvusInterface $customerCvus,
    ) {}

    public function handle(UpdateFeeCommand $command): Fee
    {
        $fee = $this->fees->findById(new FeeId($command->feeId)) ?? throw new FeeNotFoundException;
        $this->confirmation->confirm($command->adminId, $command->code);

        if ($command->customerId !== null && ! $this->customers->isActive($command->customerId)) {
            throw new CustomerNotEligibleException;
        }

        if ($command->cvuId !== null && ($command->customerId === null || ! $this->customerCvus->isActiveForCustomer($command->customerId, $command->cvuId))) {
            throw new CvuNotAvailableForFeeException;
        }

        if ($this->fees->existsActive($command->customerId, $command->terms->type, $command->terms->method, $command->cvuId, $fee->id())) {
            throw new ActiveFeeAlreadyExistsException;
        }

        $before = clone $fee;
        $fee->reassign($command->terms, $command->customerId, $command->cvuId);
        $this->fees->save($fee);
        $this->audit->recordFeeUpdated($command->adminId, $command->ipAddress, $before, $fee);

        return $fee;
    }
}

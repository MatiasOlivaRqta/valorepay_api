<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\CreateFee;

use ValorePay\Fees\Application\Contracts\CustomerCvusInterface;
use ValorePay\Fees\Application\Contracts\CustomerStatusInterface;
use ValorePay\Fees\Application\Contracts\FeeAuditTrailInterface;
use ValorePay\Fees\Application\Exceptions\ActiveFeeAlreadyExistsException;
use ValorePay\Fees\Application\Exceptions\CustomerNotEligibleException;
use ValorePay\Fees\Application\Exceptions\CvuNotAvailableForFeeException;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;

final class CreateFeeHandler
{
    public function __construct(
        private readonly FeeRepositoryInterface $fees,
        private readonly FeeAuditTrailInterface $audit,
        private readonly CustomerStatusInterface $customers,
        private readonly CustomerCvusInterface $customerCvus,
    ) {}

    public function handle(CreateFeeCommand $command): Fee
    {
        if ($command->customerId !== null && ! $this->customers->isActive($command->customerId)) {
            throw new CustomerNotEligibleException;
        }

        if ($command->cvuId !== null && ($command->customerId === null || ! $this->customerCvus->isActiveForCustomer($command->customerId, $command->cvuId))) {
            throw new CvuNotAvailableForFeeException;
        }

        if ($this->fees->existsActive($command->customerId, $command->terms->type, $command->terms->method, $command->cvuId)) {
            throw new ActiveFeeAlreadyExistsException;
        }

        $fee = match (true) {
            $command->customerId === null => Fee::createDefault($this->fees->nextId(), $command->terms, $command->adminId),
            $command->cvuId !== null => Fee::createForAccount($this->fees->nextId(), $command->terms, $command->adminId, $command->customerId, $command->cvuId),
            default => Fee::createForCustomer($this->fees->nextId(), $command->terms, $command->adminId, $command->customerId),
        };
        $this->fees->save($fee);
        $this->audit->recordFeeCreated($command->adminId, $command->ipAddress, $fee);

        return $fee;
    }
}

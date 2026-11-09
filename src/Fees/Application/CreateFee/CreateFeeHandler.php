<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\CreateFee;

use ValorePay\Fees\Application\Contracts\CustomerStatusInterface;
use ValorePay\Fees\Application\Contracts\FeeAuditTrailInterface;
use ValorePay\Fees\Application\Exceptions\ActiveFeeAlreadyExistsException;
use ValorePay\Fees\Application\Exceptions\CustomerNotEligibleException;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;

final class CreateFeeHandler
{
    public function __construct(
        private readonly FeeRepositoryInterface $fees,
        private readonly FeeAuditTrailInterface $audit,
        private readonly CustomerStatusInterface $customers,
    ) {}

    public function handle(CreateFeeCommand $command): Fee
    {
        if ($command->customerId !== null && ! $this->customers->isActive($command->customerId)) {
            throw new CustomerNotEligibleException;
        }

        if ($this->fees->existsActive($command->customerId, $command->terms->type, $command->terms->method)) {
            throw new ActiveFeeAlreadyExistsException;
        }

        $fee = $command->customerId === null
            ? Fee::createDefault($this->fees->nextId(), $command->terms, $command->adminId)
            : Fee::createForCustomer($this->fees->nextId(), $command->terms, $command->adminId, $command->customerId);
        $this->fees->save($fee);
        $this->audit->recordFeeCreated($command->adminId, $command->ipAddress, $fee);

        return $fee;
    }
}

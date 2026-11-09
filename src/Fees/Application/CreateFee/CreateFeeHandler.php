<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\CreateFee;

use ValorePay\Fees\Application\Contracts\FeeAuditTrailInterface;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;

final class CreateFeeHandler
{
    public function __construct(
        private readonly FeeRepositoryInterface $fees,
        private readonly FeeAuditTrailInterface $audit,
    ) {}

    public function handle(CreateFeeCommand $command): Fee
    {
        if ($this->fees->existsActiveDefault($command->terms->type, $command->terms->method)) {
            throw new ActiveFeeAlreadyExistsException;
        }

        $fee = Fee::createDefault($this->fees->nextId(), $command->terms, $command->adminId);
        $this->fees->save($fee);
        $this->audit->recordFeeCreated($command->adminId, $command->ipAddress, $fee);

        return $fee;
    }
}

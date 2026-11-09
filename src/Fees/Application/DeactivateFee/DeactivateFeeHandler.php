<?php

declare(strict_types=1);

namespace ValorePay\Fees\Application\DeactivateFee;

use ValorePay\Fees\Application\Contracts\FeeAuditTrailInterface;
use ValorePay\Fees\Application\Contracts\TwoFactorConfirmationInterface;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Domain\Fee\Fee;
use ValorePay\Fees\Domain\Fee\FeeId;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;

final class DeactivateFeeHandler
{
    public function __construct(
        private readonly FeeRepositoryInterface $fees,
        private readonly FeeAuditTrailInterface $audit,
        private readonly TwoFactorConfirmationInterface $confirmation,
    ) {}

    public function handle(DeactivateFeeCommand $command): Fee
    {
        $fee = $this->fees->findById(new FeeId($command->feeId)) ?? throw new FeeNotFoundException;
        $this->confirmation->confirm($command->adminId, $command->code);
        $before = clone $fee;
        $fee->deactivate();
        $this->fees->save($fee);
        $this->audit->recordFeeDeactivated($command->adminId, $command->ipAddress, $before, $fee);

        return $fee;
    }
}

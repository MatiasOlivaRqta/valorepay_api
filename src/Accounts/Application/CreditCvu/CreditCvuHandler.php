<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\CreditCvu;

use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Domain\Cvu\CvuBalanceRepositoryInterface;
use ValorePay\Accounts\Domain\Cvu\CvuId;

final class CreditCvuHandler
{
    public function __construct(private readonly CvuBalanceRepositoryInterface $cvus) {}

    public function handle(CreditCvuCommand $command): void
    {
        $cvu = $this->cvus->lock(new CvuId($command->cvuId)) ?? throw new CvuNotFoundException;
        $this->cvus->saveBalance($cvu->credit($command->amountInCents));
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\DebitCvu;

use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Application\Exceptions\InsufficientBalanceException;
use ValorePay\Accounts\Domain\Cvu\CvuBalanceRepositoryInterface;
use ValorePay\Accounts\Domain\Cvu\CvuId;
use ValorePay\Accounts\Domain\Cvu\Exceptions\InsufficientBalanceException as DomainInsufficientBalanceException;

final class DebitCvuHandler
{
    public function __construct(private readonly CvuBalanceRepositoryInterface $cvus) {}

    public function handle(DebitCvuCommand $command): void
    {
        $cvu = $this->cvus->lock(new CvuId($command->cvuId)) ?? throw new CvuNotFoundException;

        if ($cvu->customerId() !== $command->customerId || ! $cvu->isActive() || $cvu->isClosed()) {
            throw new CvuNotFoundException;
        }

        try {
            $debited = $cvu->debit($command->amountInCents);
        } catch (DomainInsufficientBalanceException $exception) {
            throw new InsufficientBalanceException(previous: $exception);
        }

        $this->cvus->saveBalance($debited);
    }
}

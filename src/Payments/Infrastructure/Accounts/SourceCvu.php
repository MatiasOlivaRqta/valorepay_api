<?php

declare(strict_types=1);

namespace ValorePay\Payments\Infrastructure\Accounts;

use ValorePay\Accounts\Application\CreditCvu\CreditCvuCommand;
use ValorePay\Accounts\Application\CreditCvu\CreditCvuHandler;
use ValorePay\Accounts\Application\DebitCvu\DebitCvuCommand;
use ValorePay\Accounts\Application\DebitCvu\DebitCvuHandler;
use ValorePay\Accounts\Application\GetTransferSourceCvu\GetTransferSourceCvuHandler;
use ValorePay\Payments\Application\Contracts\SourceCvu as SourceCvuData;
use ValorePay\Payments\Application\Contracts\SourceCvuInterface;

final class SourceCvu implements SourceCvuInterface
{
    public function __construct(
        private readonly GetTransferSourceCvuHandler $sources,
        private readonly DebitCvuHandler $debits,
        private readonly CreditCvuHandler $credits,
    ) {}

    public function find(string $customerId, string $cvuId): SourceCvuData
    {
        $source = $this->sources->handle($customerId, $cvuId);

        return new SourceCvuData($source->id, $source->number, $source->provider);
    }

    public function debit(string $customerId, string $cvuId, int $amountInCents): void
    {
        $this->debits->handle(new DebitCvuCommand($customerId, $cvuId, $amountInCents));
    }

    public function credit(string $cvuId, int $amountInCents): void
    {
        $this->credits->handle(new CreditCvuCommand($cvuId, $amountInCents));
    }
}

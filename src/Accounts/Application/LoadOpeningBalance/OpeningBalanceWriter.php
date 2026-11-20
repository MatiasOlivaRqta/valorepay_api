<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\LoadOpeningBalance;

use ValorePay\Accounts\Application\Contracts\OpeningBalanceLedgerInterface;
use ValorePay\Accounts\Application\CreditCvu\CreditCvuCommand;
use ValorePay\Accounts\Application\CreditCvu\CreditCvuHandler;

final class OpeningBalanceWriter
{
    public function __construct(private readonly CreditCvuHandler $credits, private readonly OpeningBalanceLedgerInterface $ledger) {}

    public function write(string $cvuId, int $amountInCents): void
    {
        $this->credits->handle(new CreditCvuCommand($cvuId, $amountInCents));
        $this->ledger->record($cvuId, $amountInCents);
    }
}

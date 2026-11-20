<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Application\LoadOpeningBalance;

use ValorePay\Accounts\Application\Contracts\BalanceTransactionManagerInterface;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Domain\Cvu\CvuBalanceRepositoryInterface;

final class LoadOpeningBalanceHandler
{
    public function __construct(
        private readonly CvuBalanceRepositoryInterface $cvus,
        private readonly OpeningBalanceWriter $writer,
        private readonly BalanceTransactionManagerInterface $transactions,
    ) {}

    public function handle(string $number, int $amountInCents): void
    {
        $this->transactions->run(function () use ($number, $amountInCents): void {
            $cvu = $this->cvus->lockByNumber($number) ?? throw new CvuNotFoundException;
            $this->writer->write($cvu->id()->value, $amountInCents);
        });
    }
}

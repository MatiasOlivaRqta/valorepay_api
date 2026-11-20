<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Console;

use Illuminate\Console\Command;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Application\LoadOpeningBalance\LoadOpeningBalanceHandler;
use ValorePay\Accounts\Domain\Cvu\Exceptions\InvalidAmountException;

final class OpeningBalanceCommand extends Command
{
    protected $signature = 'accounts:opening-balance {cvu} {amountInCents}';

    protected $description = 'Credit a CVU opening balance and record balanced ledger entries';

    public function handle(LoadOpeningBalanceHandler $handler): int
    {
        $amount = filter_var($this->argument('amountInCents'), FILTER_VALIDATE_INT);

        if ($amount === false || $amount <= 0) {
            $this->error('The amount must be a positive integer in cents.');

            return self::FAILURE;
        }

        try {
            $handler->handle((string) $this->argument('cvu'), $amount);
        } catch (CvuNotFoundException|InvalidAmountException) {
            $this->error('The CVU or amount is invalid.');

            return self::FAILURE;
        }

        $this->info('Opening balance recorded.');

        return self::SUCCESS;
    }
}

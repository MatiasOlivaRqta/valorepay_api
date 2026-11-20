<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use ValorePay\Ledger\Domain\LedgerTransaction\LedgerTransactionRepositoryInterface;
use ValorePay\Ledger\Infrastructure\Persistence\Eloquent\EloquentLedgerTransactionRepository;

final class LedgerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LedgerTransactionRepositoryInterface::class, EloquentLedgerTransactionRepository::class);
    }
}

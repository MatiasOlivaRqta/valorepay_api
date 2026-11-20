<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ValorePay\Payments\Application\Contracts\LedgerInterface;
use ValorePay\Payments\Application\Contracts\SourceCvuInterface;
use ValorePay\Payments\Application\Contracts\TransactionManagerInterface;
use ValorePay\Payments\Application\Contracts\TransferBankGatewayInterface;
use ValorePay\Payments\Application\Contracts\TwoFactorConfirmationInterface;
use ValorePay\Payments\Domain\Transfer\TransferRepositoryInterface;
use ValorePay\Payments\Infrastructure\Accounts\SourceCvu;
use ValorePay\Payments\Infrastructure\Bank\BankSimulator\BankSimulatorTransferClient;
use ValorePay\Payments\Infrastructure\Bank\BankSimulator\BankSimulatorTransferGateway;
use ValorePay\Payments\Infrastructure\Customers\TwoFactorConfirmation;
use ValorePay\Payments\Infrastructure\Ledger\Ledger;
use ValorePay\Payments\Infrastructure\Persistence\Eloquent\EloquentTransferRepository;
use ValorePay\Payments\Infrastructure\Persistence\LaravelTransactionManager;

final class PaymentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TransferRepositoryInterface::class, EloquentTransferRepository::class);
        $this->app->bind(SourceCvuInterface::class, SourceCvu::class);
        $this->app->bind(LedgerInterface::class, Ledger::class);
        $this->app->bind(TwoFactorConfirmationInterface::class, TwoFactorConfirmation::class);
        $this->app->bind(TransactionManagerInterface::class, LaravelTransactionManager::class);
        $this->app->bind(TransferBankGatewayInterface::class, BankSimulatorTransferGateway::class);
        $this->app->bind(BankSimulatorTransferClient::class, fn (): BankSimulatorTransferClient => new BankSimulatorTransferClient(
            (string) config('banks.base_url'), [
                'A' => (string) config('banks.bank_a.api_key'),
                'B' => (string) config('banks.bank_b.api_key'),
            ],
        ));
    }

    public function boot(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::prefix('api/v1')->middleware('api')->group(base_path('src/Payments/Infrastructure/Http/routes.php'));
    }
}

<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ValorePay\Accounts\Application\Contracts\BalanceTransactionManagerInterface;
use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Contracts\CustomerDirectoryInterface;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\Contracts\CvuRetrySchedulerInterface;
use ValorePay\Accounts\Application\Contracts\OpeningBalanceLedgerInterface;
use ValorePay\Accounts\Application\Contracts\TwoFactorConfirmationInterface;
use ValorePay\Accounts\Application\OpenCustomerCvu\OpenCustomerCvuHandler;
use ValorePay\Accounts\Application\RetryCustomerCvu\RetryCustomerCvuHandler;
use ValorePay\Accounts\Domain\Cvu\CvuBalanceRepositoryInterface;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;
use ValorePay\Accounts\Domain\Cvu\Provider;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvuRepositoryInterface;
use ValorePay\Accounts\Infrastructure\Access\TwoFactorConfirmation;
use ValorePay\Accounts\Infrastructure\Audit\AuditTrail;
use ValorePay\Accounts\Infrastructure\Bank\BankSimulator\BankSimulatorClient;
use ValorePay\Accounts\Infrastructure\Bank\BankSimulator\BankSimulatorGateway;
use ValorePay\Accounts\Infrastructure\Bank\CircuitBreaker;
use ValorePay\Accounts\Infrastructure\Bank\FailoverBankGateway;
use ValorePay\Accounts\Infrastructure\Console\OpeningBalanceCommand;
use ValorePay\Accounts\Infrastructure\Customers\CustomerDirectory;
use ValorePay\Accounts\Infrastructure\Ledger\OpeningBalanceLedger;
use ValorePay\Accounts\Infrastructure\Persistence\BalanceTransactionManager;
use ValorePay\Accounts\Infrastructure\Persistence\Eloquent\EloquentCvuBalanceRepository;
use ValorePay\Accounts\Infrastructure\Persistence\Eloquent\EloquentCvuRepository;
use ValorePay\Accounts\Infrastructure\Persistence\Eloquent\EloquentPendingCvuRepository;
use ValorePay\Accounts\Infrastructure\Queue\QueuedCvuRetryScheduler;

final class AccountsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CvuBalanceRepositoryInterface::class, EloquentCvuBalanceRepository::class);
        $this->app->bind(OpeningBalanceLedgerInterface::class, OpeningBalanceLedger::class);
        $this->app->bind(BalanceTransactionManagerInterface::class, BalanceTransactionManager::class);
        $this->app->bind(BankGatewayInterface::class, function (): FailoverBankGateway {
            $banks = [];

            foreach (config('banks.priority') as $name) {
                $provider = Provider::from(trim($name));
                $banks[$provider->value] = $this->bankGateway($provider);
            }

            $banks[Provider::A->value] ??= $this->bankGateway(Provider::A);
            $banks[Provider::B->value] ??= $this->bankGateway(Provider::B);

            return new FailoverBankGateway($banks, new CircuitBreaker(
                Cache::store(),
                (int) config('banks.circuit_breaker.failure_threshold'),
                (int) config('banks.circuit_breaker.open_seconds'),
            ));
        });
        $this->app->when(RetryCustomerCvuHandler::class)
            ->needs(OpenCustomerCvuHandler::class)
            ->give(fn (): OpenCustomerCvuHandler => new OpenCustomerCvuHandler(
                $this->app->make(CvuRepositoryInterface::class),
                $this->bankGateway(Provider::A),
            ));
        $this->app->bind(CustomerDirectoryInterface::class, CustomerDirectory::class);
        $this->app->bind(CvuRepositoryInterface::class, EloquentCvuRepository::class);
        $this->app->bind(PendingCvuRepositoryInterface::class, EloquentPendingCvuRepository::class);
        $this->app->bind(CvuRetrySchedulerInterface::class, QueuedCvuRetryScheduler::class);
        $this->app->bind(CvuAuditTrailInterface::class, AuditTrail::class);
        $this->app->bind(TwoFactorConfirmationInterface::class, TwoFactorConfirmation::class);
    }

    private function bankGateway(Provider $provider): BankSimulatorGateway
    {
        $bank = strtolower($provider->value);

        return new BankSimulatorGateway(new BankSimulatorClient(
            (string) config('banks.base_url'),
            $bank,
            (string) config('banks.bank_'.$bank.'.api_key'),
        ), $provider);
    }

    public function boot(): void
    {
        $this->commands([OpeningBalanceCommand::class]);

        if ($this->app->routesAreCached()) {
            return;
        }

        Route::prefix('api/v1')
            ->middleware('api')
            ->group(base_path('src/Accounts/Infrastructure/Http/routes.php'));
    }
}

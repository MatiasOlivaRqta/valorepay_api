<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Application\Contracts\CustomerDirectoryInterface;
use ValorePay\Accounts\Application\Contracts\CvuAuditTrailInterface;
use ValorePay\Accounts\Application\Contracts\CvuRetrySchedulerInterface;
use ValorePay\Accounts\Application\Contracts\TwoFactorConfirmationInterface;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvuRepositoryInterface;
use ValorePay\Accounts\Infrastructure\Access\TwoFactorConfirmation;
use ValorePay\Accounts\Infrastructure\Audit\AuditTrail;
use ValorePay\Accounts\Infrastructure\Bank\BankSimulator\BankSimulatorGateway;
use ValorePay\Accounts\Infrastructure\Customers\CustomerDirectory;
use ValorePay\Accounts\Infrastructure\Persistence\Eloquent\EloquentCvuRepository;
use ValorePay\Accounts\Infrastructure\Persistence\Eloquent\EloquentPendingCvuRepository;
use ValorePay\Accounts\Infrastructure\Queue\QueuedCvuRetryScheduler;

final class AccountsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(BankGatewayInterface::class, BankSimulatorGateway::class);
        $this->app->bind(CustomerDirectoryInterface::class, CustomerDirectory::class);
        $this->app->bind(CvuRepositoryInterface::class, EloquentCvuRepository::class);
        $this->app->bind(PendingCvuRepositoryInterface::class, EloquentPendingCvuRepository::class);
        $this->app->bind(CvuRetrySchedulerInterface::class, QueuedCvuRetryScheduler::class);
        $this->app->bind(CvuAuditTrailInterface::class, AuditTrail::class);
        $this->app->bind(TwoFactorConfirmationInterface::class, TwoFactorConfirmation::class);
    }

    public function boot(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::prefix('api/v1')
            ->middleware('api')
            ->group(base_path('src/Accounts/Infrastructure/Http/routes.php'));
    }
}

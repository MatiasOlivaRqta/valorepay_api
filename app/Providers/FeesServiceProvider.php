<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ValorePay\Fees\Application\Contracts\CustomerCvusInterface;
use ValorePay\Fees\Application\Contracts\CustomerEmailsInterface;
use ValorePay\Fees\Application\Contracts\CustomerStatusInterface;
use ValorePay\Fees\Application\Contracts\FeeAuditTrailInterface;
use ValorePay\Fees\Application\Contracts\TwoFactorConfirmationInterface;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;
use ValorePay\Fees\Infrastructure\Access\TwoFactorConfirmation;
use ValorePay\Fees\Infrastructure\Accounts\CustomerCvus;
use ValorePay\Fees\Infrastructure\Audit\AuditTrail;
use ValorePay\Fees\Infrastructure\Customers\CustomerEmails;
use ValorePay\Fees\Infrastructure\Customers\CustomerStatus;
use ValorePay\Fees\Infrastructure\Persistence\Eloquent\EloquentFeeRepository;

final class FeesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(FeeRepositoryInterface::class, EloquentFeeRepository::class);
        $this->app->bind(CustomerEmailsInterface::class, CustomerEmails::class);
        $this->app->bind(CustomerCvusInterface::class, CustomerCvus::class);
        $this->app->bind(CustomerStatusInterface::class, CustomerStatus::class);
        $this->app->bind(FeeAuditTrailInterface::class, AuditTrail::class);
        $this->app->bind(TwoFactorConfirmationInterface::class, TwoFactorConfirmation::class);
    }

    public function boot(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::prefix('api/v1')
            ->middleware('api')
            ->group(base_path('src/Fees/Infrastructure/Http/routes.php'));
    }
}

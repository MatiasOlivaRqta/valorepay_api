<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\IdentityVerificationGatewayInterface;
use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;
use ValorePay\Customers\Application\Contracts\VerificationEmailSenderInterface;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;
use ValorePay\Customers\Infrastructure\Audit\AuditTrail;
use ValorePay\Customers\Infrastructure\IdentityVerification\Didit\DiditGateway;
use ValorePay\Customers\Infrastructure\Mail\LaravelVerificationEmailSender;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\EloquentCustomerRepository;
use ValorePay\Customers\Infrastructure\Persistence\LaravelTransactionManager;

final class CustomersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CustomerRepositoryInterface::class, EloquentCustomerRepository::class);
        $this->app->bind(TransactionManagerInterface::class, LaravelTransactionManager::class);
        $this->app->bind(IdentityVerificationGatewayInterface::class, DiditGateway::class);
        $this->app->bind(VerificationEmailSenderInterface::class, LaravelVerificationEmailSender::class);
        $this->app->bind(CustomerAuditTrailInterface::class, AuditTrail::class);
    }

    public function boot(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::prefix('api/v1/admin')
            ->middleware('api')
            ->group(base_path('src/Customers/Infrastructure/Http/routes.php'));
    }
}

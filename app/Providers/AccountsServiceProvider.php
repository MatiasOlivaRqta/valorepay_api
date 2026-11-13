<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use ValorePay\Accounts\Application\Contracts\BankGatewayInterface;
use ValorePay\Accounts\Domain\Cvu\CvuRepositoryInterface;
use ValorePay\Accounts\Infrastructure\Bank\BankSimulator\BankSimulatorGateway;
use ValorePay\Accounts\Infrastructure\Persistence\Eloquent\EloquentCvuRepository;

final class AccountsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(BankGatewayInterface::class, BankSimulatorGateway::class);
        $this->app->bind(CvuRepositoryInterface::class, EloquentCvuRepository::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use ValorePay\Audit\Domain\AuditEntry\AuditEntryRepositoryInterface;
use ValorePay\Audit\Infrastructure\Persistence\Eloquent\EloquentAuditEntryRepository;

final class AuditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AuditEntryRepositoryInterface::class, EloquentAuditEntryRepository::class);
    }
}

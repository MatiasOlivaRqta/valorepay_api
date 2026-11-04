<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ValorePay\Access\Application\Contracts\AccessTokenIssuerInterface;
use ValorePay\Access\Application\Contracts\AccessTokenRevokerInterface;
use ValorePay\Access\Application\Contracts\AuditTrailInterface;
use ValorePay\Access\Application\Contracts\LogInAttemptLimiterInterface;
use ValorePay\Access\Application\Contracts\PasswordHasherInterface;
use ValorePay\Access\Application\Contracts\RecoveryCodeGeneratorInterface;
use ValorePay\Access\Application\Contracts\TwoFactorAttemptLimiterInterface;
use ValorePay\Access\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Access\Application\Contracts\TwoFactorEnrollmentInterface;
use ValorePay\Access\Application\Contracts\TwoFactorTokensInterface;
use ValorePay\Access\Domain\Admin\AdminRepositoryInterface;
use ValorePay\Access\Infrastructure\Audit\AuditTrail;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\EloquentAdminRepository;
use ValorePay\Access\Infrastructure\Security\LaravelPasswordHasher;
use ValorePay\Access\Infrastructure\Security\RandomRecoveryCodeGenerator;
use ValorePay\Access\Infrastructure\Security\RateLimiterLogInAttemptLimiter;
use ValorePay\Access\Infrastructure\Security\RateLimiterTwoFactorAttemptLimiter;
use ValorePay\Access\Infrastructure\Security\SanctumAccessTokenIssuer;
use ValorePay\Access\Infrastructure\Security\SanctumAccessTokenRevoker;
use ValorePay\Access\Infrastructure\Security\SanctumTwoFactorTokens;
use ValorePay\Access\Infrastructure\TwoFactor\RobThree\RobThreeTwoFactorAuthenticator;

final class AccessServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AdminRepositoryInterface::class, EloquentAdminRepository::class);
        $this->app->bind(AuditTrailInterface::class, AuditTrail::class);
        $this->app->bind(PasswordHasherInterface::class, LaravelPasswordHasher::class);
        $this->app->bind(RecoveryCodeGeneratorInterface::class, RandomRecoveryCodeGenerator::class);
        $this->app->bind(LogInAttemptLimiterInterface::class, RateLimiterLogInAttemptLimiter::class);
        $this->app->bind(TwoFactorAttemptLimiterInterface::class, RateLimiterTwoFactorAttemptLimiter::class);
        $this->app->bind(AccessTokenIssuerInterface::class, SanctumAccessTokenIssuer::class);
        $this->app->bind(TwoFactorTokensInterface::class, SanctumTwoFactorTokens::class);
        $this->app->bind(AccessTokenRevokerInterface::class, SanctumAccessTokenRevoker::class);
        $this->app->bind(TwoFactorEnrollmentInterface::class, RobThreeTwoFactorAuthenticator::class);
        $this->app->bind(TwoFactorCodeVerifierInterface::class, RobThreeTwoFactorAuthenticator::class);
    }

    public function boot(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        Route::prefix('api/v1/admin')
            ->middleware('api')
            ->group(base_path('src/Access/Infrastructure/Http/routes.php'));
    }
}

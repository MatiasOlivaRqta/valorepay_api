<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ValorePay\Access\Application\Auth\LogIn\AccessTokenIssuer;
use ValorePay\Access\Application\Auth\LogIn\LogInAttemptLimiter;
use ValorePay\Access\Application\Auth\LogIn\PasswordHasher;
use ValorePay\Access\Application\Auth\LogIn\TwoFactorTokens;
use ValorePay\Access\Application\Auth\LogOut\AccessTokenRevoker;
use ValorePay\Access\Application\TwoFactor\StartTwoFactorLinking\TwoFactorEnrollment;
use ValorePay\Access\Application\TwoFactor\TwoFactorCodeVerifier;
use ValorePay\Access\Application\TwoFactor\VerifyTwoFactorChallenge\TwoFactorAttemptLimiter;
use ValorePay\Access\Domain\Admin\AdminRepository;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\EloquentAdminRepository;
use ValorePay\Access\Infrastructure\Security\LaravelPasswordHasher;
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
        $this->app->bind(AdminRepository::class, EloquentAdminRepository::class);
        $this->app->bind(PasswordHasher::class, LaravelPasswordHasher::class);
        $this->app->bind(LogInAttemptLimiter::class, RateLimiterLogInAttemptLimiter::class);
        $this->app->bind(TwoFactorAttemptLimiter::class, RateLimiterTwoFactorAttemptLimiter::class);
        $this->app->bind(AccessTokenIssuer::class, SanctumAccessTokenIssuer::class);
        $this->app->bind(TwoFactorTokens::class, SanctumTwoFactorTokens::class);
        $this->app->bind(AccessTokenRevoker::class, SanctumAccessTokenRevoker::class);
        $this->app->bind(TwoFactorEnrollment::class, RobThreeTwoFactorAuthenticator::class);
        $this->app->bind(TwoFactorCodeVerifier::class, RobThreeTwoFactorAuthenticator::class);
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

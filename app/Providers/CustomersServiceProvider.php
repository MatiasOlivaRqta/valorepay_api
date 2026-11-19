<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ValorePay\Customers\Application\Contracts\ClientTokensInterface;
use ValorePay\Customers\Application\Contracts\CustomerAccountsInterface;
use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\CustomerCvuStatusInterface;
use ValorePay\Customers\Application\Contracts\CustomerDeactivationLockInterface;
use ValorePay\Customers\Application\Contracts\CustomerFeesInterface;
use ValorePay\Customers\Application\Contracts\EmailConfirmationEmailSenderInterface;
use ValorePay\Customers\Application\Contracts\IdentityVerificationGatewayInterface;
use ValorePay\Customers\Application\Contracts\KycWebhookEventsInterface;
use ValorePay\Customers\Application\Contracts\LogInAttemptLimiterInterface;
use ValorePay\Customers\Application\Contracts\PasswordHasherInterface;
use ValorePay\Customers\Application\Contracts\PasswordLinkEmailSenderInterface;
use ValorePay\Customers\Application\Contracts\PasswordTokenGeneratorInterface;
use ValorePay\Customers\Application\Contracts\RecoveryCodeGeneratorInterface;
use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;
use ValorePay\Customers\Application\Contracts\TwoFactorAttemptLimiterInterface;
use ValorePay\Customers\Application\Contracts\TwoFactorCodeVerifierInterface;
use ValorePay\Customers\Application\Contracts\TwoFactorConfirmationInterface;
use ValorePay\Customers\Application\Contracts\TwoFactorEnrollmentInterface;
use ValorePay\Customers\Application\Contracts\VerificationEmailSenderInterface;
use ValorePay\Customers\Application\EmailConfirmation\EmailConfirmationLinkSender;
use ValorePay\Customers\Application\PasswordLink\PasswordLinkSender;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;
use ValorePay\Customers\Domain\CustomerDocument\CustomerDocumentRepositoryInterface;
use ValorePay\Customers\Domain\KycVerification\KycVerificationRepositoryInterface;
use ValorePay\Customers\Infrastructure\Access\TwoFactorConfirmation;
use ValorePay\Customers\Infrastructure\Accounts\CustomerAccounts;
use ValorePay\Customers\Infrastructure\Accounts\CustomerCvuStatus;
use ValorePay\Customers\Infrastructure\Audit\AuditTrail;
use ValorePay\Customers\Infrastructure\Fees\CustomerFees;
use ValorePay\Customers\Infrastructure\Http\Auth\TokenFromCookie;
use ValorePay\Customers\Infrastructure\IdentityVerification\Didit\DiditGateway;
use ValorePay\Customers\Infrastructure\IdentityVerification\Didit\DiditWebhookSignature;
use ValorePay\Customers\Infrastructure\Lock\CacheCustomerDeactivationLock;
use ValorePay\Customers\Infrastructure\Mail\LaravelEmailConfirmationEmailSender;
use ValorePay\Customers\Infrastructure\Mail\LaravelPasswordLinkEmailSender;
use ValorePay\Customers\Infrastructure\Mail\LaravelVerificationEmailSender;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\EloquentCustomerDocumentRepository;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\EloquentCustomerRepository;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\EloquentKycVerificationRepository;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\EloquentKycWebhookEvents;
use ValorePay\Customers\Infrastructure\Persistence\LaravelTransactionManager;
use ValorePay\Customers\Infrastructure\Security\LaravelPasswordHasher;
use ValorePay\Customers\Infrastructure\Security\RandomPasswordTokenGenerator;
use ValorePay\Customers\Infrastructure\Security\RandomRecoveryCodeGenerator;
use ValorePay\Customers\Infrastructure\Security\RateLimiterLogInAttemptLimiter;
use ValorePay\Customers\Infrastructure\Security\RateLimiterTwoFactorAttemptLimiter;
use ValorePay\Customers\Infrastructure\Security\SanctumClientTokens;
use ValorePay\Customers\Infrastructure\TwoFactor\RobThree\RobThreeTwoFactorAuthenticator;

final class CustomersServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ClientTokensInterface::class, SanctumClientTokens::class);
        $this->app->bind(LogInAttemptLimiterInterface::class, RateLimiterLogInAttemptLimiter::class);
        $this->app->bind(TwoFactorAttemptLimiterInterface::class, RateLimiterTwoFactorAttemptLimiter::class);
        $this->app->bind(TwoFactorCodeVerifierInterface::class, RobThreeTwoFactorAuthenticator::class);
        $this->app->bind(TwoFactorEnrollmentInterface::class, RobThreeTwoFactorAuthenticator::class);

        $this->app->when(EmailConfirmationLinkSender::class)
            ->needs('$linkUrl')
            ->give(fn (): string => (string) config('customers.email_confirmation_url', ''));

        $this->app->when(PasswordLinkSender::class)
            ->needs('$linkUrl')
            ->give(fn (): string => (string) config('customers.password_link_url', ''));

        $this->app->bind(CustomerRepositoryInterface::class, EloquentCustomerRepository::class);
        $this->app->bind(CustomerDocumentRepositoryInterface::class, EloquentCustomerDocumentRepository::class);
        $this->app->bind(KycVerificationRepositoryInterface::class, EloquentKycVerificationRepository::class);
        $this->app->bind(TransactionManagerInterface::class, LaravelTransactionManager::class);
        $this->app->bind(IdentityVerificationGatewayInterface::class, DiditGateway::class);
        $this->app->bind(VerificationEmailSenderInterface::class, LaravelVerificationEmailSender::class);
        $this->app->bind(PasswordHasherInterface::class, LaravelPasswordHasher::class);
        $this->app->bind(PasswordLinkEmailSenderInterface::class, LaravelPasswordLinkEmailSender::class);
        $this->app->bind(EmailConfirmationEmailSenderInterface::class, LaravelEmailConfirmationEmailSender::class);
        $this->app->bind(PasswordTokenGeneratorInterface::class, RandomPasswordTokenGenerator::class);
        $this->app->bind(RecoveryCodeGeneratorInterface::class, RandomRecoveryCodeGenerator::class);
        $this->app->bind(CustomerAuditTrailInterface::class, AuditTrail::class);
        $this->app->bind(CustomerFeesInterface::class, CustomerFees::class);
        $this->app->bind(CustomerAccountsInterface::class, CustomerAccounts::class);
        $this->app->bind(CustomerDeactivationLockInterface::class, function (): CacheCustomerDeactivationLock {
            $store = Cache::getStore();
            assert($store instanceof LockProvider);

            return new CacheCustomerDeactivationLock($store);
        });
        $this->app->bind(TwoFactorConfirmationInterface::class, TwoFactorConfirmation::class);
        $this->app->bind(CustomerCvuStatusInterface::class, CustomerCvuStatus::class);
        $this->app->bind(KycWebhookEventsInterface::class, EloquentKycWebhookEvents::class);
        $this->app->bind(DiditWebhookSignature::class, fn (): DiditWebhookSignature => new DiditWebhookSignature(
            (string) config('identity_verification.didit.webhook_secret'),
        ));
    }

    public function boot(): void
    {
        RateLimiter::for('client-two-factor', fn (Request $request): Limit => Limit::perMinute(5)
            ->by((string) $request->user('client')?->getAuthIdentifier()));

        RateLimiter::for('email-confirmation', fn (Request $request): Limit => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('password-link', fn (Request $request): Limit => Limit::perMinute(5)
            ->by($request->ip().'|'.strtolower($request->string('email')->toString())));

        if ($this->app->routesAreCached()) {
            return;
        }

        Route::prefix('api/v1')
            ->middleware('api')
            ->group(base_path('src/Customers/Infrastructure/Http/routes.php'));

        Route::prefix('api/v1/client')
            ->middleware(['api', TokenFromCookie::class])
            ->group(base_path('src/Customers/Infrastructure/Http/client-routes.php'));
    }
}

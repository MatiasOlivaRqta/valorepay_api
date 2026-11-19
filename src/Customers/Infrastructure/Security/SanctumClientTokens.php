<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Security;

use Laravel\Sanctum\PersonalAccessToken;
use ValorePay\Customers\Application\Contracts\ClientTokensInterface;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\CustomerModel;

final class SanctumClientTokens implements ClientTokensInterface
{
    private const TWO_FACTOR_EXPIRATION_MINUTES = 10;

    private const CLIENT_EXPIRATION_MINUTES = 60;

    public function issueTwoFactorToken(CustomerId $customerId): string
    {
        $customer = CustomerModel::query()->findOrFail($customerId->value);

        return $customer->createToken('two-factor', ['two-factor'], now()->addMinutes(self::TWO_FACTOR_EXPIRATION_MINUTES))->plainTextToken;
    }

    public function issueClientToken(CustomerId $customerId): string
    {
        $customer = CustomerModel::query()->findOrFail($customerId->value);

        return $customer->createToken('client', ['client'], now()->addMinutes(self::CLIENT_EXPIRATION_MINUTES))->plainTextToken;
    }

    public function revokeAllTokens(CustomerId $customerId): void
    {
        PersonalAccessToken::query()
            ->where('tokenable_type', (new CustomerModel)->getMorphClass())
            ->where('tokenable_id', $customerId->value)
            ->delete();
    }

    public function revokeTwoFactorTokens(CustomerId $customerId): void
    {
        PersonalAccessToken::query()
            ->where('tokenable_type', (new CustomerModel)->getMorphClass())
            ->where('tokenable_id', $customerId->value)
            ->where('name', 'two-factor')
            ->whereJsonContains('abilities', 'two-factor')
            ->whereJsonLength('abilities', 1)
            ->delete();
    }
}

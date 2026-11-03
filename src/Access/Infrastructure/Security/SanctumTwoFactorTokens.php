<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Security;

use Laravel\Sanctum\PersonalAccessToken;
use ValorePay\Access\Application\Contracts\TwoFactorTokensInterface;
use ValorePay\Access\Application\LogIn\IssuedToken;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

final class SanctumTwoFactorTokens implements TwoFactorTokensInterface
{
    private const EXPIRATION_MINUTES = 10;

    public function issueFor(AdminId $adminId): IssuedToken
    {
        $admin = AdminModel::query()->findOrFail($adminId->value);
        $expiresAt = now()->addMinutes(self::EXPIRATION_MINUTES)->toDateTimeImmutable();
        $token = $admin->createToken('two-factor', ['two-factor'], $expiresAt);

        return new IssuedToken($token->plainTextToken, $expiresAt);
    }

    public function revokeFor(AdminId $adminId): void
    {
        PersonalAccessToken::query()
            ->where('tokenable_type', (new AdminModel)->getMorphClass())
            ->where('tokenable_id', $adminId->value)
            ->where('name', 'two-factor')
            ->whereJsonContains('abilities', 'two-factor')
            ->whereJsonLength('abilities', 1)
            ->delete();
    }
}

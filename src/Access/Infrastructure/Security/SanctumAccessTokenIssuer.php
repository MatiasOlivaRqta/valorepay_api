<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Security;

use ValorePay\Access\Application\Contracts\AccessTokenIssuerInterface;
use ValorePay\Access\Application\LogIn\IssuedToken;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

final class SanctumAccessTokenIssuer implements AccessTokenIssuerInterface
{
    private const EXPIRATION_MINUTES = 60;

    public function issueFor(AdminId $adminId): IssuedToken
    {
        $admin = AdminModel::query()->findOrFail($adminId->value);
        $expiresAt = now()->addMinutes(self::EXPIRATION_MINUTES)->toDateTimeImmutable();
        $token = $admin->createToken('admin', ['admin'], $expiresAt);

        return new IssuedToken($token->plainTextToken, $expiresAt);
    }
}

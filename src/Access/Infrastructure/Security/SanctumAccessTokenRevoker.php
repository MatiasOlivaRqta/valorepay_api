<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Security;

use Laravel\Sanctum\PersonalAccessToken;
use ValorePay\Access\Application\Contracts\AccessTokenRevokerInterface;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

final class SanctumAccessTokenRevoker implements AccessTokenRevokerInterface
{
    public function revokeAllFor(AdminId $adminId): void
    {
        PersonalAccessToken::query()
            ->where('tokenable_type', (new AdminModel)->getMorphClass())
            ->where('tokenable_id', $adminId->value)
            ->delete();
    }
}

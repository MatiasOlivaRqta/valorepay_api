<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Security;

use ValorePay\Access\Application\LogOut\AccessTokenRevoker;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

final class SanctumAccessTokenRevoker implements AccessTokenRevoker
{
    public function revokeAllFor(AdminId $adminId): void
    {
        $admin = AdminModel::query()->findOrFail($adminId->value);

        $admin->tokens()->delete();
    }
}

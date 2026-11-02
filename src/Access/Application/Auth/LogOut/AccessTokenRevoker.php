<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Auth\LogOut;

use ValorePay\Access\Domain\Admin\AdminId;

interface AccessTokenRevoker
{
    public function revokeAllFor(AdminId $adminId): void;
}

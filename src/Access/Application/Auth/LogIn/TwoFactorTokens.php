<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Auth\LogIn;

use ValorePay\Access\Domain\Admin\AdminId;

interface TwoFactorTokens
{
    public function issueFor(AdminId $adminId): IssuedToken;

    public function revokeFor(AdminId $adminId): void;
}

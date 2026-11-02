<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Auth\LogIn;

use ValorePay\Access\Domain\Admin\AdminId;

interface AccessTokenIssuer
{
    public function issueFor(AdminId $adminId): IssuedToken;
}

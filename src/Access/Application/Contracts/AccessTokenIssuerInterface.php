<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Contracts;

use ValorePay\Access\Application\LogIn\IssuedToken;
use ValorePay\Access\Domain\Admin\AdminId;

interface AccessTokenIssuerInterface
{
    public function issueFor(AdminId $adminId): IssuedToken;
}

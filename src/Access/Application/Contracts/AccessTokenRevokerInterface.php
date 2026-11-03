<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Contracts;

use ValorePay\Access\Domain\Admin\AdminId;

interface AccessTokenRevokerInterface
{
    public function revokeAllFor(AdminId $adminId): void;
}

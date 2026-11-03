<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\LogOut;

use ValorePay\Access\Application\Contracts\AccessTokenRevokerInterface;
use ValorePay\Access\Domain\Admin\AdminId;

final class LogOutHandler
{
    public function __construct(private readonly AccessTokenRevokerInterface $revoker) {}

    public function handle(LogOutCommand $command): void
    {
        $this->revoker->revokeAllFor(new AdminId($command->adminId));
    }
}

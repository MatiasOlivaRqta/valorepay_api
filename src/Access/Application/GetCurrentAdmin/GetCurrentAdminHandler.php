<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\GetCurrentAdmin;

use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminRepositoryInterface;

final class GetCurrentAdminHandler
{
    public function __construct(private readonly AdminRepositoryInterface $admins) {}

    public function handle(GetCurrentAdminCommand $command): Admin
    {
        $admin = $this->admins->findById(new AdminId($command->adminId));

        if ($admin === null) {
            throw new AdminNotFoundException;
        }

        return $admin;
    }
}

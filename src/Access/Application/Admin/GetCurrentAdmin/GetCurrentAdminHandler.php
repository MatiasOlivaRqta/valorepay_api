<?php

declare(strict_types=1);

namespace ValorePay\Access\Application\Admin\GetCurrentAdmin;

use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminRepository;

final class GetCurrentAdminHandler
{
    public function __construct(private readonly AdminRepository $admins) {}

    public function handle(GetCurrentAdminCommand $command): Admin
    {
        $admin = $this->admins->findById(new AdminId($command->adminId));

        if ($admin === null) {
            throw new AdminNotFound;
        }

        return $admin;
    }
}

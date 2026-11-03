<?php

declare(strict_types=1);

namespace ValorePay\Access\Domain\Admin;

interface AdminRepositoryInterface
{
    public function findByEmail(Email $email): ?Admin;

    public function findById(AdminId $id): ?Admin;

    public function save(Admin $admin): void;
}

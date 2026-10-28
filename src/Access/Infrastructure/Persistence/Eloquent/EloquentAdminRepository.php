<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Persistence\Eloquent;

use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminProfile;
use ValorePay\Access\Domain\Admin\AdminRepository;
use ValorePay\Access\Domain\Admin\Email;

final class EloquentAdminRepository implements AdminRepository
{
    public function findByEmail(Email $email): ?Admin
    {
        return $this->toDomain(AdminModel::query()->where('email', $email->value)->first());
    }

    public function findById(AdminId $id): ?Admin
    {
        return $this->toDomain(AdminModel::query()->find($id->value));
    }

    private function toDomain(?AdminModel $model): ?Admin
    {
        if ($model === null) {
            return null;
        }

        return new Admin(
            new AdminId($model->id),
            new AdminProfile($model->name, new Email($model->email)),
            $model->password,
        );
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Persistence\Eloquent;

use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminProfile;
use ValorePay\Access\Domain\Admin\AdminRepositoryInterface;
use ValorePay\Access\Domain\Admin\Email;

final class EloquentAdminRepository implements AdminRepositoryInterface
{
    public function findByEmail(Email $email): ?Admin
    {
        return $this->toDomain(AdminModel::query()->where('email', $email->value)->first());
    }

    public function findById(AdminId $id): ?Admin
    {
        return $this->toDomain(AdminModel::query()->find($id->value));
    }

    public function save(Admin $admin): void
    {
        $model = AdminModel::query()->findOrFail($admin->id()->value);
        $model->update([
            'two_factor_secret' => $admin->twoFactorSecret(),
            'pending_two_factor_secret' => $admin->pendingTwoFactorSecret(),
        ]);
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
            pendingTwoFactorSecret: $model->pending_two_factor_secret,
            linkedTwoFactorSecret: $model->two_factor_secret,
        );
    }
}

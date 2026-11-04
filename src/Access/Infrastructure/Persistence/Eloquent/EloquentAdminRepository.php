<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Persistence\Eloquent;

use Illuminate\Support\Facades\DB;
use ValorePay\Access\Domain\Admin\Admin;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\AdminProfile;
use ValorePay\Access\Domain\Admin\AdminRepositoryInterface;
use ValorePay\Access\Domain\Admin\Email;
use ValorePay\Access\Domain\Admin\Exceptions\RecoveryCodeNotFoundException;
use ValorePay\Access\Domain\Admin\RecoveryCode;

final class EloquentAdminRepository implements AdminRepositoryInterface
{
    public function findByEmail(Email $email): ?Admin
    {
        return $this->toDomain(AdminModel::query()->with('recoveryCodes')->where('email', $email->value)->first());
    }

    public function findById(AdminId $id): ?Admin
    {
        return $this->toDomain(AdminModel::query()->with('recoveryCodes')->find($id->value));
    }

    public function save(Admin $admin): void
    {
        DB::transaction(function () use ($admin): void {
            $model = AdminModel::query()->findOrFail($admin->id()->value);
            $model->update([
                'two_factor_secret' => $admin->twoFactorSecret(),
                'pending_two_factor_secret' => $admin->pendingTwoFactorSecret(),
            ]);

            foreach ($admin->recoveryCodes() as $code) {
                $this->persistRecoveryCode($model, $code);
            }
        });
    }

    private function persistRecoveryCode(AdminModel $model, RecoveryCode $code): void
    {
        if ($code->usedAt === null) {
            $model->recoveryCodes()->firstOrCreate(
                ['code_hash' => $code->hash],
                ['used_at' => $code->usedAt],
            );

            return;
        }

        $updated = $model->recoveryCodes()
            ->where('code_hash', $code->hash)
            ->whereNull('used_at')
            ->update(['used_at' => $code->usedAt]);

        if ($updated > 0) {
            return;
        }

        $storedCode = $model->recoveryCodes()->where('code_hash', $code->hash)->first();

        if ($storedCode !== null && $storedCode->used_at !== null && $storedCode->used_at != $code->usedAt) {
            throw new RecoveryCodeNotFoundException;
        }

        $model->recoveryCodes()->firstOrCreate(
            ['code_hash' => $code->hash],
            ['used_at' => $code->usedAt],
        );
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
            recoveryCodes: array_values($model->recoveryCodes->map(
                static fn (AdminRecoveryCodeModel $code): RecoveryCode => new RecoveryCode($code->code_hash, $code->used_at),
            )->all()),
        );
    }
}

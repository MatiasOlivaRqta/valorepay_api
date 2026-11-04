<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use ValorePay\Access\Domain\Admin\AdminId;
use ValorePay\Access\Domain\Admin\Exceptions\RecoveryCodeNotFoundException;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\EloquentAdminRepository;

uses(RefreshDatabase::class);

it('saves the two-factor secrets encrypted and loads them back', function (): void {
    $model = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $repository = new EloquentAdminRepository;
    $adminId = new AdminId($model->id);

    $admin = $repository->findById($adminId);
    $admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');
    $repository->save($admin);

    $pending = $repository->findById($adminId);
    $pendingRow = DB::table('admins')->where('id', $model->id)->first();
    $loadedPendingSecret = $pending->pendingTwoFactorSecret();

    $pending->confirmTwoFactorLinking([]);
    $repository->save($pending);

    $linked = $repository->findById($adminId);
    $linkedRow = DB::table('admins')->where('id', $model->id)->first();

    expect($loadedPendingSecret)->toBe('JBSWY3DPEHPK3PXP')
        ->and($pendingRow->pending_two_factor_secret)->not->toBeNull()
        ->and($pendingRow->pending_two_factor_secret)->not->toContain('JBSWY3DPEHPK3PXP')
        ->and($linked->isTwoFactorEnabled())->toBeTrue()
        ->and($linked->pendingTwoFactorSecret())->toBeNull()
        ->and($linkedRow->two_factor_secret)->not->toBeNull()
        ->and($linkedRow->two_factor_secret)->not->toContain('JBSWY3DPEHPK3PXP')
        ->and($linkedRow->pending_two_factor_secret)->toBeNull();
});

it('persists the recovery codes and their used_at', function (): void {
    $model = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $repository = new EloquentAdminRepository;
    $adminId = new AdminId($model->id);
    $admin = $repository->findById($adminId);
    $admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');
    $admin->confirmTwoFactorLinking(['first-code-hash', 'second-code-hash']);
    $repository->save($admin);

    $linked = $repository->findById($adminId);
    $linked->consumeRecoveryCode('first-code-hash', new DateTimeImmutable('2026-11-04 10:00:00'));
    $repository->save($linked);

    $reloaded = $repository->findById($adminId);
    $usedRow = DB::table('admin_recovery_codes')->where('code_hash', 'first-code-hash')->first();

    expect($reloaded->unusedRecoveryCodeHashes())->toBe(['second-code-hash'])
        ->and(DB::table('admin_recovery_codes')->where('admin_id', $model->id)->count())->toBe(2)
        ->and($usedRow->used_at)->toBe('2026-11-04 10:00:00');
});

it('refuses to save a recovery code already used by a concurrent request', function (): void {
    $model = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $repository = new EloquentAdminRepository;
    $adminId = new AdminId($model->id);
    $admin = $repository->findById($adminId);
    $admin->startTwoFactorLinking('JBSWY3DPEHPK3PXP');
    $admin->confirmTwoFactorLinking(['first-code-hash']);
    $repository->save($admin);

    $firstRequest = $repository->findById($adminId);
    $secondRequest = $repository->findById($adminId);
    $firstRequest->consumeRecoveryCode('first-code-hash', new DateTimeImmutable('2026-11-04 10:00:00'));
    $secondRequest->consumeRecoveryCode('first-code-hash', new DateTimeImmutable('2026-11-04 10:00:01'));
    $repository->save($firstRequest);

    $repository->save($secondRequest);
})->throws(RecoveryCodeNotFoundException::class);

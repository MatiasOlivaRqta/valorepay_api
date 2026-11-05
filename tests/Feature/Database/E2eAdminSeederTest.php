<?php

declare(strict_types=1);

use Database\Seeders\E2eAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

it('seeds an e2e admin with two-factor linked when the secret is configured', function (): void {
    config([
        'demo.admin_password' => 'seeded-demo-password',
        'demo.e2e_admin_totp_secret' => 'JBSWY3DPEHPK3PXP',
    ]);

    $this->seed(E2eAdminSeeder::class);

    $admin = AdminModel::query()->where('email', 'e2e-admin@valorepay.test')->firstOrFail();

    expect($admin->two_factor_secret)->toBe('JBSWY3DPEHPK3PXP');

    $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'e2e-admin@valorepay.test',
        'password' => 'seeded-demo-password',
    ])->assertOk();
});

it('seeds nothing when the secret is not configured', function (): void {
    config([
        'demo.admin_password' => 'seeded-demo-password',
        'demo.e2e_admin_totp_secret' => null,
    ]);

    $this->seed(E2eAdminSeeder::class);

    expect(AdminModel::query()->where('email', 'e2e-admin@valorepay.test')->exists())->toBeFalse();
});

it('seeds nothing in production', function (): void {
    config([
        'demo.admin_password' => 'seeded-demo-password',
        'demo.e2e_admin_totp_secret' => 'JBSWY3DPEHPK3PXP',
    ]);
    $this->app['env'] = 'production';

    (new E2eAdminSeeder)->run();

    expect(AdminModel::query()->where('email', 'e2e-admin@valorepay.test')->exists())->toBeFalse();
});

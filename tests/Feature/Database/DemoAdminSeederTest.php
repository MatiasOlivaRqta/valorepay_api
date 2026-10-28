<?php

declare(strict_types=1);

use Database\Seeders\DemoAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

it('seeds a demo admin who can log in with the configured password', function (): void {
    config(['demo.admin_password' => 'seeded-demo-password']);

    $this->seed(DemoAdminSeeder::class);

    $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'seeded-demo-password',
    ])->assertOk();
});

it('keeps a single demo admin when seeded twice', function (): void {
    config(['demo.admin_password' => 'seeded-demo-password']);

    $this->seed(DemoAdminSeeder::class);
    $this->seed(DemoAdminSeeder::class);

    expect(AdminModel::query()->where('email', 'admin@valorepay.test')->count())->toBe(1);
});

it('refuses to seed without a configured password', function (): void {
    config(['demo.admin_password' => '']);

    $this->seed(DemoAdminSeeder::class);
})->throws(RuntimeException::class);

<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

final class DemoAdminSeeder extends Seeder
{
    private const EMAIL = 'admin@valorepay.test';

    private const NAME = 'Demo Admin';

    public function run(): void
    {
        $password = config('demo.admin_password');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('DEMO_ADMIN_PASSWORD is not set.');
        }

        AdminModel::query()->updateOrCreate(
            ['email' => self::EMAIL],
            ['name' => self::NAME, 'password' => $password],
        );
    }
}

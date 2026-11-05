<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

final class E2eAdminSeeder extends Seeder
{
    private const EMAIL = 'e2e-admin@valorepay.test';

    private const NAME = 'E2E Admin';

    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $secret = config('demo.e2e_admin_totp_secret');

        if (! is_string($secret) || $secret === '') {
            return;
        }

        AdminModel::query()->updateOrCreate(
            ['email' => self::EMAIL],
            [
                'name' => self::NAME,
                'password' => config('demo.admin_password'),
                'two_factor_secret' => $secret,
            ],
        );
    }
}

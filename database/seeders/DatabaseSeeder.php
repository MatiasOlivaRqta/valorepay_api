<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DemoAdminSeeder::class);
        $this->call(DemoCustomerSeeder::class);
        $this->call(E2eAdminSeeder::class);
    }
}

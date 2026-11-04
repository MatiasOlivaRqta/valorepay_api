<?php

declare(strict_types=1);

use Database\Seeders\DemoCustomerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('creates 45 demo customers', function (): void {
    $this->seed(DemoCustomerSeeder::class);

    expect(DB::table('customers')->count())->toBe(45)
        ->and(DB::table('customers')->distinct()->count('email'))->toBe(45);
});

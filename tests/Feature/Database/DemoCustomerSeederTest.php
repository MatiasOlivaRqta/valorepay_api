<?php

declare(strict_types=1);

use Database\Seeders\DemoCustomerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use ValorePay\Customers\Domain\CustomerDocument\Cuit;

uses(RefreshDatabase::class);

it('creates 45 demo customers', function (): void {
    $this->seed(DemoCustomerSeeder::class);

    expect(DB::table('customers')->count())->toBe(45)
        ->and(DB::table('customers')->distinct()->count('email'))->toBe(45);
});

it('gives every demo customer exactly one valid CUIT, even when seeded twice', function (): void {
    $this->seed(DemoCustomerSeeder::class);
    $this->seed(DemoCustomerSeeder::class);

    $taxIds = DB::table('customer_docs')->where('type', 'TAXID')->get(['customer_id', 'doc']);
    expect($taxIds)->toHaveCount(45)
        ->and($taxIds->pluck('customer_id')->unique())->toHaveCount(45);
    $taxIds->each(fn (object $taxId) => expect(new Cuit($taxId->doc))->toBeInstanceOf(Cuit::class));
});

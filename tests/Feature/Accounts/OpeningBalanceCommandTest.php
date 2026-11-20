<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('credits the opening balance and records the entry against opening_balance', function (): void {
    $customerId = (string) Str::uuid7();
    DB::table('customers')->insert(['id' => $customerId, 'email' => 'acme@valorepay.test', 'type' => 'B', 'nick' => 'Acme', 'active' => true, 'transfer' => true, 'is_pep' => false]);
    $cvuId = (string) Str::uuid7();
    DB::table('cvus')->insert(['id' => $cvuId, 'customer_id' => $customerId, 'provider' => 'A', 'cvu' => '0000123400000000000011', 'alias' => null, 'balance' => 0, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);

    $this->artisan('accounts:opening-balance', ['cvu' => '0000123400000000000011', 'amountInCents' => 150000])
        ->assertSuccessful();

    expect((int) DB::table('cvus')->where('id', $cvuId)->value('balance'))->toBe(150000)
        ->and((int) DB::table('ledger_entries')->where('account', 'cvu:'.$cvuId)->sum('amount_in_cents'))->toBe(150000)
        ->and((int) DB::table('ledger_entries')->where('account', 'opening_balance')->sum('amount_in_cents'))->toBe(-150000);
});

it('fails for an unknown CVU without recording anything', function (): void {
    $this->artisan('accounts:opening-balance', ['cvu' => '0000123400000000000011', 'amountInCents' => 150000])
        ->assertFailed();

    expect(DB::table('ledger_entries')->count())->toBe(0);
});

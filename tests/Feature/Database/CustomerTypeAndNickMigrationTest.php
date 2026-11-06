<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function customerTypeAndNickMigration(): object
{
    return require database_path('migrations/2026_11_07_000000_add_type_and_nick_to_customers.php');
}

function clientCustomerRow(string $email): array
{
    return [
        'id' => (string) Str::uuid(),
        'email' => $email,
        'active' => true,
        'first_name' => 'Alex',
        'last_name' => 'Garcia',
        'dob' => '1990-05-15',
        'transfer' => false,
        'gender' => 'not_specified',
        'is_pep' => false,
    ];
}

function businessCustomerRow(string $email): array
{
    return [
        'id' => (string) Str::uuid(),
        'email' => $email,
        'active' => false,
        'transfer' => false,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Acme',
    ];
}

it('assigns type C to existing customers', function (): void {
    $migration = customerTypeAndNickMigration();
    $migration->down();
    DB::table('customers')->insert(clientCustomerRow('existing@valorepay.test'));

    $migration->up();

    expect(DB::table('customers')->where('email', 'existing@valorepay.test')->value('type'))->toBe('C');
});

it('allows a type B customer without personal data', function (): void {
    DB::table('customers')->insert(businessCustomerRow('acme@valorepay.test'));

    expect(DB::table('customers')->where('email', 'acme@valorepay.test')->value('nick'))->toBe('Acme');
});

it('deletes type B customers and keeps the rest when reverted', function (): void {
    DB::table('customers')->insert(clientCustomerRow('client@valorepay.test'));
    DB::table('customers')->insert(businessCustomerRow('acme@valorepay.test'));

    customerTypeAndNickMigration()->down();

    expect(DB::table('customers')->pluck('email')->all())->toBe(['client@valorepay.test'])
        ->and(Schema::hasColumns('customers', ['type']))->toBeFalse()
        ->and(Schema::hasColumns('customers', ['nick']))->toBeFalse();
});

it('requires personal data again when reverted', function (): void {
    customerTypeAndNickMigration()->down();

    DB::table('customers')->insert([...clientCustomerRow('client@valorepay.test'), 'first_name' => null]);
})->throws(QueryException::class);

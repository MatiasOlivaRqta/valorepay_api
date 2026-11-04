<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
});

function insertCustomers(int $count): void
{
    for ($number = 1; $number <= $count; $number++) {
        DB::table('customers')->insert([
            'id' => (string) Str::uuid7(),
            'email' => "customer{$number}@valorepay.test",
            'first_name' => "First{$number}",
            'last_name' => "Last{$number}",
            'dob' => '1990-01-01',
            'gender' => 'not_specified',
            'active' => true,
            'transfer' => false,
            'is_pep' => false,
            'created_at' => Carbon::parse('2026-01-01 00:00:00')->addMinutes($number),
            'updated_at' => Carbon::parse('2026-01-01 00:00:00')->addMinutes($number),
        ]);
    }
}

it('returns the 20 newest customers with the pagination meta', function (): void {
    insertCustomers(25);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers');

    $response->assertOk()
        ->assertJsonPath('message', 'Customers.')
        ->assertJsonCount(20, 'data')
        ->assertJsonPath('data.0', [
            'id' => DB::table('customers')->where('email', 'customer25@valorepay.test')->value('id'),
            'first_name' => 'First25',
            'last_name' => 'Last25',
            'email' => 'customer25@valorepay.test',
            'active' => true,
        ])
        ->assertJsonPath('data.19.email', 'customer6@valorepay.test')
        ->assertJsonPath('meta', [
            'current_page' => 1,
            'per_page' => 20,
            'total' => 25,
            'last_page' => 2,
        ]);
});

it('returns the remaining customers on the second page', function (): void {
    insertCustomers(25);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?page=2');

    $response->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('data.0.email', 'customer5@valorepay.test')
        ->assertJsonPath('data.4.email', 'customer1@valorepay.test')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.total', 25);
});

it('honors per_page', function (): void {
    insertCustomers(25);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers?per_page=10');

    $response->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.per_page', 10)
        ->assertJsonPath('meta.last_page', 3);
});

it('returns 422 VALIDATION_ERROR for an invalid page or per_page', function (string $query, string $field): void {
    $response = $this->withToken($this->token)->getJson("/api/v1/admin/customers?{$query}");

    $response->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors([$field]);
})->with([
    ['page=0', 'page'],
    ['page=abc', 'page'],
    ['per_page=0', 'per_page'],
    ['per_page=101', 'per_page'],
]);

it('excludes deactivated customers from data and total', function (): void {
    insertCustomers(3);
    DB::table('customers')->where('email', 'customer2@valorepay.test')->update(['deleted_at' => now()]);

    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers');

    $response->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.email', 'customer3@valorepay.test')
        ->assertJsonPath('data.1.email', 'customer1@valorepay.test')
        ->assertJsonPath('meta.total', 2);
});

it('returns an empty list with total 0 when there are no customers', function (): void {
    $response = $this->withToken($this->token)->getJson('/api/v1/admin/customers');

    $response->assertOk()
        ->assertJsonPath('data', [])
        ->assertJsonPath('meta', [
            'current_page' => 1,
            'per_page' => 20,
            'total' => 0,
            'last_page' => 1,
        ]);
});

it('returns 401 without a token', function (): void {
    $this->getJson('/api/v1/admin/customers')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('returns 403 with a two-factor token', function (): void {
    $admin = AdminModel::query()->firstOrFail();
    $twoFactorToken = $admin->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;

    $this->withToken($twoFactorToken)->getJson('/api/v1/admin/customers')
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');
});

it('breaks created_at ties by id so every customer appears on exactly one page', function (): void {
    $ids = [
        '0199f1d2-0000-7000-8000-000000000003',
        '0199f1d2-0000-7000-8000-000000000001',
        '0199f1d2-0000-7000-8000-000000000004',
        '0199f1d2-0000-7000-8000-000000000002',
    ];
    foreach ($ids as $index => $id) {
        DB::table('customers')->insert([
            'id' => $id,
            'email' => "tie{$index}@valorepay.test",
            'first_name' => 'Tie',
            'last_name' => "Customer{$index}",
            'dob' => '1990-01-01',
            'gender' => 'not_specified',
            'active' => true,
            'transfer' => false,
            'is_pep' => false,
            'created_at' => '2026-01-01 00:00:00',
            'updated_at' => '2026-01-01 00:00:00',
        ]);
    }

    $firstPage = $this->withToken($this->token)->getJson('/api/v1/admin/customers?per_page=2')->json('data.*.id');
    $secondPage = $this->withToken($this->token)->getJson('/api/v1/admin/customers?per_page=2&page=2')->json('data.*.id');

    expect([...$firstPage, ...$secondPage])->toBe([
        '0199f1d2-0000-7000-8000-000000000004',
        '0199f1d2-0000-7000-8000-000000000003',
        '0199f1d2-0000-7000-8000-000000000002',
        '0199f1d2-0000-7000-8000-000000000001',
    ]);
});

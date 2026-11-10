<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
});

function insertCustomerToRead(): string
{
    $id = (string) Str::uuid7();
    DB::table('customers')->insert([
        'id' => $id,
        'email' => 'ana@valorepay.test',
        'first_name' => 'Ana',
        'last_name' => 'Lopez',
        'dob' => '1990-01-01',
        'gender' => 'female',
        'active' => true,
        'transfer' => false,
        'is_pep' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $id;
}

it('returns the customer', function (): void {
    $id = insertCustomerToRead();

    $this->withToken($this->token)->getJson("/api/v1/admin/customers/{$id}")
        ->assertOk()
        ->assertJsonPath('data.id', $id)
        ->assertJsonPath('data.type', 'C')
        ->assertJsonPath('data.email', 'ana@valorepay.test')
        ->assertJsonPath('data.first_name', 'Ana')
        ->assertJsonPath('data.last_name', 'Lopez')
        ->assertJsonPath('data.dob', '1990-01-01')
        ->assertJsonPath('data.gender', 'female')
        ->assertJsonPath('data.is_pep', true)
        ->assertJsonPath('data.active', true);
});

it('returns 404 CUSTOMER_NOT_FOUND for an unknown customer', function (): void {
    $this->withToken($this->token)->getJson('/api/v1/admin/customers/'.Str::uuid7())
        ->assertNotFound()
        ->assertJsonPath('code', 'CUSTOMER_NOT_FOUND')
        ->assertJsonPath('data', null);
});

it('rejects requests without a token', function (): void {
    $this->getJson('/api/v1/admin/customers/'.insertCustomerToRead())
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('rejects a token without the admin ability', function (): void {
    $token = $this->admin->createToken('other', ['other'], now()->addHour())->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/admin/customers/'.insertCustomerToRead())
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');
});

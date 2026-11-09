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

/** @param array<string, mixed> $overrides */
function insertFeeToShow(array $overrides = []): string
{
    $id = (string) Str::uuid7();
    DB::table('fees')->insert([
        'id' => $id,
        'customer_id' => null,
        'cvu_id' => null,
        'type' => 'WDW',
        'method' => 'qr',
        'fee_percentage' => 150,
        'fee_fix' => 1000,
        'active' => true,
        'requested_by' => (string) Str::uuid7(),
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);

    return $id;
}

function insertCustomerToShow(string $email): string
{
    $id = (string) Str::uuid7();
    DB::table('customers')->insert([
        'id' => $id,
        'email' => $email,
        'first_name' => 'First',
        'last_name' => 'Last',
        'dob' => '1990-01-01',
        'gender' => 'not_specified',
        'active' => true,
        'transfer' => false,
        'is_pep' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $id;
}

it('returns a customer fee with the customer email', function (): void {
    $customerId = insertCustomerToShow('ana@valorepay.test');
    $feeId = insertFeeToShow(['customer_id' => $customerId]);

    $this->withToken($this->token)->getJson("/api/v1/admin/fees/{$feeId}")
        ->assertOk()
        ->assertJsonPath('data.id', $feeId)
        ->assertJsonPath('data.customer_id', $customerId)
        ->assertJsonPath('data.customer_email', 'ana@valorepay.test')
        ->assertJsonPath('data.type', 'WDW')
        ->assertJsonPath('data.method', 'qr')
        ->assertJsonPath('data.fee_percentage', 150)
        ->assertJsonPath('data.fee_fix', 1000)
        ->assertJsonPath('data.active', true);
});

it('returns a default fee without customer email', function (): void {
    $feeId = insertFeeToShow(['active' => false]);

    $this->withToken($this->token)->getJson("/api/v1/admin/fees/{$feeId}")
        ->assertOk()
        ->assertJsonPath('data.customer_id', null)
        ->assertJsonPath('data.customer_email', null)
        ->assertJsonPath('data.active', false);
});

it('returns 404 for an unknown fee', function (): void {
    $this->withToken($this->token)->getJson('/api/v1/admin/fees/'.Str::uuid7())
        ->assertNotFound()
        ->assertJsonPath('code', 'FEE_NOT_FOUND');
});

it('returns 404 for an id that is not a uuid', function (): void {
    $this->withToken($this->token)->getJson('/api/v1/admin/fees/not-a-uuid')->assertNotFound();
    $this->withToken($this->token)->patchJson('/api/v1/admin/fees/not-a-uuid', [
        'fee_percentage' => 275,
        'fee_fix' => 50,
        'code' => '123456',
    ])->assertNotFound();
});

it('rejects requests without a token', function (): void {
    $this->getJson('/api/v1/admin/fees/'.insertFeeToShow())
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

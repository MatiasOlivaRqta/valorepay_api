<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
        'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
});

/** @param array<string, mixed> $overrides */
function insertFeeToEdit(array $overrides = []): string
{
    $id = (string) Str::uuid7();
    DB::table('fees')->insert([
        'id' => $id,
        'customer_id' => null,
        'cvu_id' => null,
        'type' => 'DEP',
        'method' => 'cvu',
        'fee_percentage' => 150,
        'fee_fix' => 1000,
        'active' => true,
        'requested_by' => (string) Str::uuid7(),
        'created_at' => Carbon::parse('2026-01-01 00:00:00'),
        'updated_at' => Carbon::parse('2026-01-01 00:00:00'),
        ...$overrides,
    ]);

    return $id;
}

function validTotpCode(): string
{
    return totpCodeForDemoSecret(intdiv(time(), 30));
}

function wrongTotpCode(): string
{
    return totpCodeForDemoSecret(intdiv(time(), 30) - 20);
}

/** @param array<string, mixed> $overrides */
function updateFee(object $test, string $feeId, array $overrides = [], ?string $token = null): TestResponse
{
    return $test->withToken($token ?? $test->token)->patchJson("/api/v1/admin/fees/{$feeId}", [
        'customer_id' => null,
        'type' => 'DEP',
        'method' => 'cvu',
        'fee_percentage' => 275,
        'fee_fix' => 50,
        'code' => validTotpCode(),
        ...$overrides,
    ]);
}

function assertFeeUnchanged(string $feeId): void
{
    $fee = DB::table('fees')->where('id', $feeId)->first();
    expect($fee->fee_percentage)->toBe(150)
        ->and($fee->fee_fix)->toBe(1000)
        ->and(DB::table('audit_system')->where('action', 'fee_updated')->count())->toBe(0);
}

it('updates the fee terms and records the old and new values in the audit log', function (): void {
    $feeId = insertFeeToEdit();

    $response = updateFee($this, $feeId);

    $response->assertOk()
        ->assertJsonPath('message', 'Fee updated.')
        ->assertJsonPath('data.id', $feeId)
        ->assertJsonPath('data.type', 'DEP')
        ->assertJsonPath('data.method', 'cvu')
        ->assertJsonPath('data.fee_percentage', 275)
        ->assertJsonPath('data.fee_fix', 50)
        ->assertJsonPath('data.active', true);
    $this->assertDatabaseHas('fees', ['id' => $feeId, 'fee_percentage' => 275, 'fee_fix' => 50, 'type' => 'DEP', 'method' => 'cvu']);

    $entry = DB::table('audit_system')->where('action', 'fee_updated')->sole();
    $oldValues = json_decode($entry->old_values, true);
    $newValues = json_decode($entry->new_values, true);
    expect($entry->actor_id)->toBe($this->admin->id)
        ->and($entry->target_type)->toBe('fee')
        ->and($entry->target_id)->toBe($feeId)
        ->and($entry->ip_address)->toBe('127.0.0.1')
        ->and($oldValues['fee_percentage'])->toBe(150)
        ->and($oldValues['fee_fix'])->toBe(1000)
        ->and($newValues['fee_percentage'])->toBe(275)
        ->and($newValues['fee_fix'])->toBe(50);
});

it('rejects an invalid code without changing the fee', function (): void {
    $feeId = insertFeeToEdit();

    updateFee($this, $feeId, ['code' => wrongTotpCode()])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'INVALID_TWO_FACTOR_CODE');

    assertFeeUnchanged($feeId);
});

it('locks the edit after 5 wrong codes, even with a correct code, without logging the admin out', function (): void {
    $feeId = insertFeeToEdit();
    foreach (range(1, 5) as $attempt) {
        updateFee($this, $feeId, ['code' => wrongTotpCode()])->assertJsonPath('code', 'INVALID_TWO_FACTOR_CODE');
    }

    updateFee($this, $feeId)
        ->assertTooManyRequests()
        ->assertJsonPath('code', 'TOO_MANY_TWO_FACTOR_ATTEMPTS');

    assertFeeUnchanged($feeId);
    app('auth')->forgetGuards();
    $this->withToken($this->token)->getJson('/api/v1/admin/me')->assertOk();
});

it('rejects editing an inactive fee', function (): void {
    $feeId = insertFeeToEdit(['active' => false]);

    updateFee($this, $feeId)
        ->assertStatus(409)
        ->assertJsonPath('code', 'FEE_NOT_ACTIVE')
        ->assertJsonPath('message', 'Only active fees can be edited.');

    assertFeeUnchanged($feeId);
});

it('returns 404 for an unknown fee', function (): void {
    updateFee($this, (string) Str::uuid7())
        ->assertNotFound()
        ->assertJsonPath('code', 'FEE_NOT_FOUND')
        ->assertJsonPath('message', 'Fee not found.');
});

it('rejects invalid data', function (array $overrides, string $field): void {
    $feeId = insertFeeToEdit();

    updateFee($this, $feeId, $overrides)
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors([$field]);

    assertFeeUnchanged($feeId);
})->with([
    'negative percentage' => [['fee_percentage' => -1], 'fee_percentage'],
    'percentage above 100%' => [['fee_percentage' => 10001], 'fee_percentage'],
    'non integer percentage' => [['fee_percentage' => 1.5], 'fee_percentage'],
    'missing percentage' => [['fee_percentage' => null], 'fee_percentage'],
    'negative fixed amount' => [['fee_fix' => -1], 'fee_fix'],
    'non integer fixed amount' => [['fee_fix' => 10.5], 'fee_fix'],
    'fixed amount above 999999.99' => [['fee_fix' => 100000000], 'fee_fix'],
    'missing fixed amount' => [['fee_fix' => null], 'fee_fix'],
    'missing code' => [['code' => null], 'code'],
    'code with 5 digits' => [['code' => '12345'], 'code'],
    'code with letters' => [['code' => 'abcdef'], 'code'],
    'missing type' => [['type' => null], 'type'],
    'unknown method' => [['method' => 'cash'], 'method'],
    'account without customer' => [['cvu_id' => '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e77'], 'cvu_id'],
]);

it('rejects requests without a token', function (): void {
    $feeId = insertFeeToEdit();

    $this->patchJson("/api/v1/admin/fees/{$feeId}", ['fee_percentage' => 275, 'fee_fix' => 50, 'code' => validTotpCode()])
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');

    assertFeeUnchanged($feeId);
});

it('rejects tokens without the admin ability', function (): void {
    $feeId = insertFeeToEdit();
    $token = $this->admin->createToken('two-factor', ['two-factor'], now()->addHour())->plainTextToken;

    updateFee($this, $feeId, token: $token)
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');

    assertFeeUnchanged($feeId);
});

/** @param array<string, mixed> $overrides */
function insertCustomerToEditFee(array $overrides = []): string
{
    $id = (string) Str::uuid7();
    DB::table('customers')->insert([
        'id' => $id,
        'email' => "{$id}@valorepay.test",
        'first_name' => 'First',
        'last_name' => 'Last',
        'dob' => '1990-01-01',
        'gender' => 'not_specified',
        'active' => true,
        'transfer' => false,
        'is_pep' => false,
        'created_at' => now(),
        'updated_at' => now(),
        ...$overrides,
    ]);

    return $id;
}

function insertCvuToEditFee(string $customerId, string $number): string
{
    $id = (string) Str::uuid7();
    DB::table('cvus')->insert([
        'id' => $id,
        'customer_id' => $customerId,
        'provider' => 'A',
        'cvu' => $number,
        'alias' => null,
        'balance' => 0,
        'active' => true,
        'deactivated_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $id;
}

it('moves a customer fee to default level', function (): void {
    $customerId = insertCustomerToEditFee();
    $feeId = insertFeeToEdit(['customer_id' => $customerId]);

    updateFee($this, $feeId, ['customer_id' => null, 'type' => 'WDW', 'method' => 'qr'])
        ->assertOk()
        ->assertJsonPath('data.customer_id', null)
        ->assertJsonPath('data.cvu_id', null)
        ->assertJsonPath('data.type', 'WDW')
        ->assertJsonPath('data.method', 'qr');

    $this->assertDatabaseHas('fees', ['id' => $feeId, 'customer_id' => null, 'cvu_id' => null, 'type' => 'WDW', 'method' => 'qr']);
    $entry = DB::table('audit_system')->where('action', 'fee_updated')->sole();
    expect(json_decode($entry->old_values, true)['customer_id'])->toBe($customerId)
        ->and(json_decode($entry->new_values, true)['customer_id'])->toBeNull();
});

it('moves a fee to an account of another customer', function (): void {
    $feeId = insertFeeToEdit(['customer_id' => insertCustomerToEditFee()]);
    $otherCustomerId = insertCustomerToEditFee();
    $cvuId = insertCvuToEditFee($otherCustomerId, '0000123400000000000096');

    updateFee($this, $feeId, ['customer_id' => $otherCustomerId, 'cvu_id' => $cvuId])
        ->assertOk()
        ->assertJsonPath('data.customer_id', $otherCustomerId)
        ->assertJsonPath('data.cvu_id', $cvuId)
        ->assertJsonPath('data.cvu', '0000123400000000000096');

    $this->assertDatabaseHas('fees', ['id' => $feeId, 'customer_id' => $otherCustomerId, 'cvu_id' => $cvuId]);
});

it('returns 409 ACTIVE_FEE_ALREADY_EXISTS for a duplicate combination', function (): void {
    $customerId = insertCustomerToEditFee();
    insertFeeToEdit(['customer_id' => $customerId, 'type' => 'WDW']);
    $feeId = insertFeeToEdit();

    updateFee($this, $feeId, ['customer_id' => $customerId, 'type' => 'WDW'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'ACTIVE_FEE_ALREADY_EXISTS');

    assertFeeUnchanged($feeId);
    $this->assertDatabaseHas('fees', ['id' => $feeId, 'customer_id' => null, 'type' => 'DEP']);
});

it('returns 422 for an inactive customer or a foreign account', function (string $case, string $code): void {
    $feeId = insertFeeToEdit();
    $customerId = insertCustomerToEditFee($case === 'inactive customer' ? ['active' => false] : []);
    $body = ['customer_id' => $customerId];
    if ($case === 'foreign account') {
        $body['cvu_id'] = insertCvuToEditFee(insertCustomerToEditFee(), '0000123400000000000097');
    }

    updateFee($this, $feeId, $body)
        ->assertUnprocessable()
        ->assertJsonPath('code', $code);

    assertFeeUnchanged($feeId);
    $this->assertDatabaseHas('fees', ['id' => $feeId, 'customer_id' => null, 'cvu_id' => null]);
})->with([
    'inactive customer' => ['inactive customer', 'CUSTOMER_NOT_ELIGIBLE'],
    'foreign account' => ['foreign account', 'CVU_NOT_AVAILABLE_FOR_FEE'],
]);

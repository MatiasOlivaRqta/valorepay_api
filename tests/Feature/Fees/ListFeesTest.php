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
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
});

function insertFeeCustomer(string $email): string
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

/** @param array<string, mixed> $overrides */
function insertFee(array $overrides = [], int $minute = 0): string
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
        'created_at' => Carbon::parse('2026-01-01 00:00:00')->addMinutes($minute),
        'updated_at' => Carbon::parse('2026-01-01 00:00:00')->addMinutes($minute),
        ...$overrides,
    ]);

    return $id;
}

function listFees(object $test, array $query = []): TestResponse
{
    return $test->withToken($test->token)->getJson('/api/v1/admin/fees?'.http_build_query($query));
}

it('returns the 20 newest fees with the pagination meta', function (): void {
    for ($minute = 1; $minute <= 25; $minute++) {
        insertFee(['method' => ['cvu', 'card', 'qr'][$minute % 3], 'active' => false], $minute);
    }
    $newest = DB::table('fees')->orderByDesc('created_at')->value('id');

    $response = listFees($this);

    $response->assertOk()
        ->assertJsonPath('message', 'Fees.')
        ->assertJsonCount(20, 'data')
        ->assertJsonPath('data.0.id', $newest)
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 20)
        ->assertJsonPath('meta.total', 25)
        ->assertJsonPath('meta.last_page', 2);
});

it('returns the second page with per_page', function (): void {
    for ($minute = 1; $minute <= 5; $minute++) {
        insertFee(['active' => false], $minute);
    }

    listFees($this, ['page' => 2, 'per_page' => 2])
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.last_page', 3);
});

it('shows every field, with the customer email for customer fees and null for default fees', function (): void {
    $customerId = insertFeeCustomer('ana@valorepay.test');
    $customerFeeId = insertFee(['customer_id' => $customerId, 'type' => 'WDW', 'method' => 'qr', 'fee_percentage' => 7, 'fee_fix' => 0, 'active' => false, 'requested_by' => $this->admin->id], 2);
    insertFee([], 1);

    $response = listFees($this);

    $response->assertOk()
        ->assertJsonPath('data.0', [
            'id' => $customerFeeId,
            'level' => 'customer',
            'customer_id' => $customerId,
            'customer_email' => 'ana@valorepay.test',
            'customer_active' => true,
            'cvu_id' => null,
            'cvu' => null,
            'type' => 'WDW',
            'method' => 'qr',
            'fee_percentage' => 7,
            'fee_fix' => 0,
            'active' => false,
            'requested_by' => $this->admin->id,
        ])
        ->assertJsonPath('data.1.customer_id', null)
        ->assertJsonPath('data.1.customer_email', null)
        ->assertJsonPath('data.1.customer_active', null);
});

it('marks the fees of inactive or deleted customers with customer_active false', function (): void {
    $inactiveCustomerId = insertFeeCustomer('inactive@valorepay.test');
    DB::table('customers')->where('id', $inactiveCustomerId)->update(['active' => false]);
    $deletedCustomerId = insertFeeCustomer('deleted@valorepay.test');
    DB::table('customers')->where('id', $deletedCustomerId)->update(['deleted_at' => now()]);
    insertFee(['customer_id' => $inactiveCustomerId, 'active' => false], 2);
    insertFee(['customer_id' => $deletedCustomerId, 'active' => false], 1);

    listFees($this)
        ->assertOk()
        ->assertJsonPath('data.0.customer_id', $inactiveCustomerId)
        ->assertJsonPath('data.0.customer_active', false)
        ->assertJsonPath('data.1.customer_id', $deletedCustomerId)
        ->assertJsonPath('data.1.customer_active', false);
});

it('filters by each field and by combinations', function (array $query, array $expectedKeys): void {
    $customerId = insertFeeCustomer('ana@valorepay.test');
    $ids = [
        'default-dep-cvu' => insertFee([], 1),
        'default-wdw-qr' => insertFee(['type' => 'WDW', 'method' => 'qr'], 2),
        'customer-dep-card' => insertFee(['customer_id' => $customerId, 'method' => 'card'], 3),
        'customer-wdw-cvu-inactive' => insertFee(['customer_id' => $customerId, 'type' => 'WDW', 'active' => false], 4),
    ];
    $query = array_map(fn ($value) => $value === 'CUSTOMER' ? $customerId : $value, $query);

    $response = listFees($this, $query);

    $response->assertOk();
    expect(collect($response->json('data'))->pluck('id')->all())
        ->toEqualCanonicalizing(array_map(fn (string $key) => $ids[$key], $expectedKeys));
})->with([
    'customer' => [['customer_id' => 'CUSTOMER'], ['customer-dep-card', 'customer-wdw-cvu-inactive']],
    'type' => [['type' => 'WDW'], ['default-wdw-qr', 'customer-wdw-cvu-inactive']],
    'method' => [['method' => 'cvu'], ['default-dep-cvu', 'customer-wdw-cvu-inactive']],
    'active true' => [['active' => 'true'], ['default-dep-cvu', 'default-wdw-qr', 'customer-dep-card']],
    'active false' => [['active' => 'false'], ['customer-wdw-cvu-inactive']],
    'customer and type' => [['customer_id' => 'CUSTOMER', 'type' => 'DEP'], ['customer-dep-card']],
    'type, method and active' => [['type' => 'WDW', 'method' => 'cvu', 'active' => 'false'], ['customer-wdw-cvu-inactive']],
]);

it('returns an empty list when nothing matches', function (): void {
    insertFee();

    listFees($this, ['type' => 'WDW'])
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('meta.total', 0);
});

it('rejects invalid filters', function (array $query, string $field): void {
    listFees($this, $query)
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors([$field]);
})->with([
    'unknown type' => [['type' => 'XXX'], 'type'],
    'unknown method' => [['method' => 'cash'], 'method'],
    'non boolean active' => [['active' => 'yes'], 'active'],
    'malformed customer id' => [['customer_id' => 'not-a-uuid'], 'customer_id'],
    'per_page above 100' => [['per_page' => 101], 'per_page'],
    'page below 1' => [['page' => 0], 'page'],
]);

it('rejects requests without a token', function (): void {
    $this->getJson('/api/v1/admin/fees')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('rejects tokens without the admin ability', function (): void {
    $token = $this->admin->createToken('two-factor', ['two-factor'], now()->addHour())->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/admin/fees')
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');
});

<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Fakes\Fees\FeeRepositoryThatMissesActiveFees;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;
use ValorePay\Fees\Domain\Fee\FeeRepositoryInterface;
use ValorePay\Fees\Infrastructure\Persistence\Eloquent\EloquentFeeRepository;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
});

/** @return array<string, mixed> */
function defaultFeeBody(array $overrides = []): array
{
    return [
        'type' => 'DEP',
        'method' => 'cvu',
        'fee_percentage' => 150,
        'fee_fix' => 1000,
        ...$overrides,
    ];
}

it('creates an active default fee and records the audit entry', function (): void {
    $response = $this->withToken($this->token)->postJson('/api/v1/admin/fees', defaultFeeBody());

    $response->assertCreated()
        ->assertJsonPath('message', 'Fee created.')
        ->assertJsonPath('data.customer_id', null)
        ->assertJsonPath('data.cvu_id', null)
        ->assertJsonPath('data.type', 'DEP')
        ->assertJsonPath('data.method', 'cvu')
        ->assertJsonPath('data.fee_percentage', 150)
        ->assertJsonPath('data.fee_fix', 1000)
        ->assertJsonPath('data.active', true)
        ->assertJsonPath('data.requested_by', $this->admin->id);

    $feeId = $response->json('data.id');
    $this->assertDatabaseHas('fees', [
        'id' => $feeId,
        'customer_id' => null,
        'cvu_id' => null,
        'type' => 'DEP',
        'method' => 'cvu',
        'fee_percentage' => 150,
        'fee_fix' => 1000,
        'active' => true,
        'requested_by' => $this->admin->id,
    ]);
    $this->assertDatabaseHas('audit_system', [
        'actor_id' => $this->admin->id,
        'action' => 'fee_created',
        'target_type' => 'fee',
        'target_id' => $feeId,
    ]);
});

it('accepts zero percentage and zero fixed amount', function (): void {
    $this->withToken($this->token)
        ->postJson('/api/v1/admin/fees', defaultFeeBody(['fee_percentage' => 0, 'fee_fix' => 0]))
        ->assertCreated();
});

it('rejects a second active default fee for the same type and method', function (): void {
    $this->withToken($this->token)->postJson('/api/v1/admin/fees', defaultFeeBody())->assertCreated();

    $response = $this->withToken($this->token)->postJson('/api/v1/admin/fees', defaultFeeBody(['fee_fix' => 500]));

    $response->assertStatus(409)->assertJsonPath('code', 'ACTIVE_FEE_ALREADY_EXISTS');
    expect(DB::table('fees')->count())->toBe(1)
        ->and(DB::table('audit_system')->where('action', 'fee_created')->count())->toBe(1);
});

it('allows the same type with another method', function (): void {
    $this->withToken($this->token)->postJson('/api/v1/admin/fees', defaultFeeBody())->assertCreated();

    $this->withToken($this->token)
        ->postJson('/api/v1/admin/fees', defaultFeeBody(['method' => 'qr']))
        ->assertCreated();
});

it('rejects invalid data', function (array $overrides, string $field): void {
    $response = $this->withToken($this->token)->postJson('/api/v1/admin/fees', defaultFeeBody($overrides));

    $response->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors([$field]);
    expect(DB::table('fees')->count())->toBe(0);
})->with([
    'unknown type' => [['type' => 'XXX'], 'type'],
    'missing type' => [['type' => null], 'type'],
    'unknown method' => [['method' => 'cash'], 'method'],
    'missing method' => [['method' => null], 'method'],
    'negative percentage' => [['fee_percentage' => -1], 'fee_percentage'],
    'percentage above 100%' => [['fee_percentage' => 10001], 'fee_percentage'],
    'non integer percentage' => [['fee_percentage' => 1.5], 'fee_percentage'],
    'missing percentage' => [['fee_percentage' => null], 'fee_percentage'],
    'negative fixed amount' => [['fee_fix' => -1], 'fee_fix'],
    'non integer fixed amount' => [['fee_fix' => 10.5], 'fee_fix'],
    'fixed amount above 999999.99' => [['fee_fix' => 100000000], 'fee_fix'],
    'missing fixed amount' => [['fee_fix' => null], 'fee_fix'],
]);

it('rejects requests without a token', function (): void {
    $this->postJson('/api/v1/admin/fees', defaultFeeBody())
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
    expect(DB::table('fees')->count())->toBe(0);
});

it('rejects tokens without the admin ability', function (): void {
    $token = $this->admin->createToken('two-factor', ['two-factor'], now()->addHour())->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/admin/fees', defaultFeeBody())
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');
    expect(DB::table('fees')->count())->toBe(0);
});

/** @param array<string, mixed> $overrides */
function insertCustomerForFee(array $overrides = []): string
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

it('creates an active fee for an active customer and records the audit entry', function (): void {
    $customerId = insertCustomerForFee();

    $response = $this->withToken($this->token)->postJson('/api/v1/admin/fees', defaultFeeBody(['customer_id' => $customerId]));

    $response->assertCreated()
        ->assertJsonPath('data.customer_id', $customerId)
        ->assertJsonPath('data.cvu_id', null)
        ->assertJsonPath('data.active', true)
        ->assertJsonPath('data.requested_by', $this->admin->id);
    $feeId = $response->json('data.id');
    $this->assertDatabaseHas('fees', ['id' => $feeId, 'customer_id' => $customerId, 'cvu_id' => null, 'active' => true]);
    $this->assertDatabaseHas('audit_system', ['action' => 'fee_created', 'target_type' => 'fee', 'target_id' => $feeId]);
});

it('creates a customer fee even when a default fee exists for the same type and method', function (): void {
    $customerId = insertCustomerForFee();
    $this->withToken($this->token)->postJson('/api/v1/admin/fees', defaultFeeBody())->assertCreated();

    $this->withToken($this->token)
        ->postJson('/api/v1/admin/fees', defaultFeeBody(['customer_id' => $customerId]))
        ->assertCreated();
});

it('rejects a second active fee for the same customer, type and method', function (): void {
    $customerId = insertCustomerForFee();
    $this->withToken($this->token)->postJson('/api/v1/admin/fees', defaultFeeBody(['customer_id' => $customerId]))->assertCreated();

    $this->withToken($this->token)
        ->postJson('/api/v1/admin/fees', defaultFeeBody(['customer_id' => $customerId, 'fee_fix' => 500]))
        ->assertStatus(409)
        ->assertJsonPath('code', 'ACTIVE_FEE_ALREADY_EXISTS');
    expect(DB::table('fees')->where('customer_id', $customerId)->count())->toBe(1);
});

it('rejects a customer that does not exist, is inactive or was deleted, keeping their existing fees', function (?array $customer): void {
    $customerId = $customer === null ? (string) Str::uuid7() : insertCustomerForFee($customer);
    DB::table('fees')->insert([
        'id' => (string) Str::uuid7(),
        'customer_id' => $customerId,
        'cvu_id' => null,
        'type' => 'WDW',
        'method' => 'qr',
        'fee_percentage' => 25,
        'fee_fix' => 0,
        'active' => true,
        'requested_by' => $this->admin->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $feesBefore = DB::table('fees')->orderBy('id')->get()->toArray();

    $this->withToken($this->token)
        ->postJson('/api/v1/admin/fees', defaultFeeBody(['customer_id' => $customerId]))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'CUSTOMER_NOT_ELIGIBLE');

    expect(DB::table('fees')->orderBy('id')->get()->toArray())->toEqual($feesBefore)
        ->and(DB::table('audit_system')->where('action', 'fee_created')->count())->toBe(0);
})->with([
    'nonexistent' => [null],
    'inactive' => [['active' => false]],
    'deleted' => [['deleted_at' => '2026-01-01 00:00:00']],
]);

it('rejects a customer_id that is not a uuid', function (): void {
    $this->withToken($this->token)
        ->postJson('/api/v1/admin/fees', defaultFeeBody(['customer_id' => 'not-a-uuid']))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['customer_id']);
});

it('answers 409 when a concurrent request already created the same active fee', function (): void {
    DB::table('fees')->insert([
        'id' => (string) Str::uuid7(),
        'customer_id' => null,
        'cvu_id' => null,
        'type' => 'DEP',
        'method' => 'cvu',
        'fee_percentage' => 150,
        'fee_fix' => 1000,
        'active' => true,
        'requested_by' => $this->admin->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $this->app->bind(
        FeeRepositoryInterface::class,
        fn () => new FeeRepositoryThatMissesActiveFees(new EloquentFeeRepository),
    );

    $this->withToken($this->token)->postJson('/api/v1/admin/fees', defaultFeeBody(['fee_fix' => 500]))
        ->assertStatus(409)
        ->assertJsonPath('code', 'ACTIVE_FEE_ALREADY_EXISTS');

    expect(DB::table('fees')->where('active', true)->count())->toBe(1)
        ->and(DB::table('audit_system')->where('action', 'fee_created')->count())->toBe(0);
});

function insertCvuForFee(string $customerId, bool $active = true, ?string $closedAt = null): string
{
    $id = (string) Str::uuid7();
    DB::table('cvus')->insert([
        'id' => $id,
        'customer_id' => $customerId,
        'provider' => 'A',
        'cvu' => '00001234'.str_pad((string) random_int(0, 99999999999999), 14, '0', STR_PAD_LEFT),
        'alias' => null,
        'balance' => 0,
        'active' => $active,
        'deactivated_at' => $closedAt,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $id;
}

it('creates a fee for an active account of the customer and lists it with its CVU', function (): void {
    $customerId = insertCustomerForFee();
    $cvuId = insertCvuForFee($customerId);
    $cvuNumber = DB::table('cvus')->where('id', $cvuId)->value('cvu');

    $response = $this->withToken($this->token)->postJson('/api/v1/admin/fees', defaultFeeBody(['customer_id' => $customerId, 'cvu_id' => $cvuId]));

    $response->assertCreated()
        ->assertJsonPath('data.customer_id', $customerId)
        ->assertJsonPath('data.cvu_id', $cvuId);
    $this->assertDatabaseHas('fees', ['id' => $response->json('data.id'), 'customer_id' => $customerId, 'cvu_id' => $cvuId, 'active' => true]);
    $this->withToken($this->token)->getJson('/api/v1/admin/fees')
        ->assertOk()
        ->assertJsonPath('data.0.cvu', $cvuNumber);
});

it('rejects a second active fee for the same account, type and method', function (): void {
    $customerId = insertCustomerForFee();
    $cvuId = insertCvuForFee($customerId);
    $this->withToken($this->token)->postJson('/api/v1/admin/fees', defaultFeeBody(['customer_id' => $customerId, 'cvu_id' => $cvuId]))->assertCreated();

    $this->withToken($this->token)
        ->postJson('/api/v1/admin/fees', defaultFeeBody(['customer_id' => $customerId, 'cvu_id' => $cvuId, 'fee_fix' => 500]))
        ->assertStatus(409)
        ->assertJsonPath('code', 'ACTIVE_FEE_ALREADY_EXISTS');
    expect(DB::table('fees')->where('cvu_id', $cvuId)->count())->toBe(1);
});

it('rejects a CVU of another customer, an inactive CVU and a closed CVU', function (string $case): void {
    $customerId = insertCustomerForFee();
    $cvuId = match ($case) {
        'other customer' => insertCvuForFee(insertCustomerForFee()),
        'inactive' => insertCvuForFee($customerId, active: false),
        'closed' => insertCvuForFee($customerId, active: false, closedAt: '2026-11-10 10:00:00'),
    };

    $this->withToken($this->token)
        ->postJson('/api/v1/admin/fees', defaultFeeBody(['customer_id' => $customerId, 'cvu_id' => $cvuId]))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'CVU_NOT_AVAILABLE_FOR_FEE');
    expect(DB::table('fees')->count())->toBe(0);
})->with(['other customer', 'inactive', 'closed']);

it('rejects a cvu_id without customer_id', function (): void {
    $this->withToken($this->token)
        ->postJson('/api/v1/admin/fees', defaultFeeBody(['cvu_id' => (string) Str::uuid7()]))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['customer_id']);
});

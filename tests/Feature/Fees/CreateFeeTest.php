<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

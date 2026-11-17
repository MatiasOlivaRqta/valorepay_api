<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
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

/** @param array<string, mixed> $overrides */
function insertFeeToReactivate(array $overrides = []): string
{
    $id = (string) Str::uuid7();
    DB::table('fees')->insert([
        'id' => $id,
        'customer_id' => null,
        'cvu_id' => null,
        'type' => 'DEP',
        'method' => 'card',
        'fee_percentage' => 150,
        'fee_fix' => 1000,
        'active' => false,
        'requested_by' => (string) Str::uuid7(),
        'created_at' => Carbon::parse('2026-01-01 00:00:00'),
        'updated_at' => Carbon::parse('2026-01-01 00:00:00'),
        ...$overrides,
    ]);

    return $id;
}

/** @param array<string, mixed> $overrides */
function insertCustomerForReactivation(array $overrides = []): string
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

function reactivateFeeRequest(object $test, string $feeId, ?string $token = null): TestResponse
{
    return $test->withToken($token ?? $test->token)->postJson("/api/v1/admin/fees/{$feeId}/reactivate");
}

function assertFeeStillInactive(string $feeId): void
{
    expect(DB::table('fees')->where('id', $feeId)->value('active'))->toBeFalse()
        ->and(DB::table('audit_system')->where('action', 'fee_reactivated')->count())->toBe(0);
}

it('reactivates the fee with the same terms and records the old and new state', function (): void {
    $customerId = insertCustomerForReactivation();
    $feeId = insertFeeToReactivate(['customer_id' => $customerId]);

    reactivateFeeRequest($this, $feeId)
        ->assertOk()
        ->assertJsonPath('message', 'Fee reactivated.')
        ->assertJsonPath('data.id', $feeId)
        ->assertJsonPath('data.active', true)
        ->assertJsonPath('data.customer_id', $customerId)
        ->assertJsonPath('data.fee_percentage', 150)
        ->assertJsonPath('data.fee_fix', 1000);

    $this->assertDatabaseHas('fees', ['id' => $feeId, 'active' => true, 'fee_percentage' => 150, 'fee_fix' => 1000]);
    $entry = DB::table('audit_system')->where('action', 'fee_reactivated')->sole();
    expect($entry->actor_id)->toBe($this->admin->id)
        ->and($entry->target_type)->toBe('fee')
        ->and($entry->target_id)->toBe($feeId)
        ->and($entry->ip_address)->toBe('127.0.0.1')
        ->and(json_decode($entry->old_values, true)['active'])->toBeFalse()
        ->and(json_decode($entry->new_values, true)['active'])->toBeTrue();
});

it('reactivates a default fee', function (): void {
    $feeId = insertFeeToReactivate();

    reactivateFeeRequest($this, $feeId)->assertOk()->assertJsonPath('data.active', true);
});

it('rejects reactivating a fee that is already active', function (): void {
    $feeId = insertFeeToReactivate(['active' => true]);

    reactivateFeeRequest($this, $feeId)
        ->assertStatus(409)
        ->assertJsonPath('code', 'FEE_ALREADY_ACTIVE')
        ->assertJsonPath('message', 'The fee is already active.');

    expect(DB::table('audit_system')->where('action', 'fee_reactivated')->count())->toBe(0);
});

it('rejects reactivating when another active fee exists for the same customer, type and method', function (): void {
    $customerId = insertCustomerForReactivation();
    $feeId = insertFeeToReactivate(['customer_id' => $customerId]);
    insertFeeToReactivate(['customer_id' => $customerId, 'active' => true, 'fee_fix' => 500]);

    reactivateFeeRequest($this, $feeId)
        ->assertStatus(409)
        ->assertJsonPath('code', 'ACTIVE_FEE_ALREADY_EXISTS');

    assertFeeStillInactive($feeId);
});

it('allows reactivating a customer fee while a default fee for the same type and method is active', function (): void {
    $customerId = insertCustomerForReactivation();
    $feeId = insertFeeToReactivate(['customer_id' => $customerId]);
    insertFeeToReactivate(['active' => true]);

    reactivateFeeRequest($this, $feeId)->assertOk();
});

it('rejects reactivating the fee of an inactive or deleted customer', function (array $customer): void {
    $customerId = insertCustomerForReactivation($customer);
    $feeId = insertFeeToReactivate(['customer_id' => $customerId]);

    reactivateFeeRequest($this, $feeId)
        ->assertUnprocessable()
        ->assertJsonPath('code', 'CUSTOMER_NOT_ELIGIBLE');

    assertFeeStillInactive($feeId);
})->with([
    'inactive customer' => [['active' => false]],
    'deleted customer' => [['deleted_at' => '2026-11-01 09:00:00']],
]);

it('returns 404 for an unknown fee or an id that is not a uuid', function (): void {
    reactivateFeeRequest($this, (string) Str::uuid7())
        ->assertNotFound()
        ->assertJsonPath('code', 'FEE_NOT_FOUND');

    reactivateFeeRequest($this, 'not-a-uuid')->assertNotFound();
});

it('rejects requests without a token', function (): void {
    $feeId = insertFeeToReactivate();

    $this->postJson("/api/v1/admin/fees/{$feeId}/reactivate")
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');

    assertFeeStillInactive($feeId);
});

it('rejects tokens without the admin ability', function (): void {
    $feeId = insertFeeToReactivate();
    $token = $this->admin->createToken('two-factor', ['two-factor'], now()->addHour())->plainTextToken;

    reactivateFeeRequest($this, $feeId, $token)
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');

    assertFeeStillInactive($feeId);
});

it('answers 409 when a concurrent request already activated a fee for the same combination', function (): void {
    $feeId = insertFeeToReactivate();
    insertFeeToReactivate(['active' => true, 'fee_fix' => 500]);
    $this->app->bind(
        FeeRepositoryInterface::class,
        fn () => new FeeRepositoryThatMissesActiveFees(new EloquentFeeRepository),
    );

    reactivateFeeRequest($this, $feeId)
        ->assertStatus(409)
        ->assertJsonPath('code', 'ACTIVE_FEE_ALREADY_EXISTS');

    assertFeeStillInactive($feeId);
    expect(DB::table('fees')->where('active', true)->count())->toBe(1);
});

it('returns 422 CVU_NOT_AVAILABLE_FOR_FEE when the fee cvu is not active', function (): void {
    $customerId = insertCustomerForReactivation();
    $cvuId = (string) Str::uuid7();
    DB::table('cvus')->insert([
        'id' => $cvuId,
        'customer_id' => $customerId,
        'provider' => 'A',
        'cvu' => '0000123400000000000001',
        'alias' => null,
        'balance' => 0,
        'active' => false,
        'deactivated_at' => '2026-11-10 10:00:00',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $feeId = insertFeeToReactivate(['customer_id' => $customerId, 'cvu_id' => $cvuId, 'method' => 'cvu']);

    reactivateFeeRequest($this, $feeId)
        ->assertUnprocessable()
        ->assertJsonPath('code', 'CVU_NOT_AVAILABLE_FOR_FEE');

    assertFeeStillInactive($feeId);
});

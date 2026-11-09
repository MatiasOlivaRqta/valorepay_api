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
function insertFeeToDeactivate(array $overrides = []): string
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
        'created_at' => Carbon::parse('2026-01-01 00:00:00'),
        'updated_at' => Carbon::parse('2026-01-01 00:00:00'),
        ...$overrides,
    ]);

    return $id;
}

function deactivateFee(object $test, string $feeId, ?string $code = null, ?string $token = null): TestResponse
{
    return $test->withToken($token ?? $test->token)->postJson("/api/v1/admin/fees/{$feeId}/deactivate", [
        'code' => $code ?? totpCodeForDemoSecret(intdiv(time(), 30)),
    ]);
}

function assertFeeStillActive(string $feeId): void
{
    expect(DB::table('fees')->where('id', $feeId)->value('active'))->toBeTrue()
        ->and(DB::table('audit_system')->where('action', 'fee_deactivated')->count())->toBe(0);
}

it('deactivates the fee, keeps it in the list and records the old and new state', function (): void {
    $feeId = insertFeeToDeactivate();

    deactivateFee($this, $feeId)
        ->assertOk()
        ->assertJsonPath('message', 'Fee deactivated.')
        ->assertJsonPath('data.id', $feeId)
        ->assertJsonPath('data.active', false)
        ->assertJsonPath('data.fee_percentage', 150)
        ->assertJsonPath('data.fee_fix', 1000);

    $this->assertDatabaseHas('fees', ['id' => $feeId, 'active' => false, 'fee_percentage' => 150, 'fee_fix' => 1000]);
    $this->withToken($this->token)->getJson('/api/v1/admin/fees?active=false')
        ->assertOk()
        ->assertJsonPath('data.0.id', $feeId)
        ->assertJsonPath('data.0.active', false);

    $entry = DB::table('audit_system')->where('action', 'fee_deactivated')->sole();
    expect($entry->actor_id)->toBe($this->admin->id)
        ->and($entry->target_type)->toBe('fee')
        ->and($entry->target_id)->toBe($feeId)
        ->and($entry->ip_address)->toBe('127.0.0.1')
        ->and(json_decode($entry->old_values, true)['active'])->toBeTrue()
        ->and(json_decode($entry->new_values, true)['active'])->toBeFalse();
});

it('rejects an invalid code without deactivating the fee', function (): void {
    $feeId = insertFeeToDeactivate();

    deactivateFee($this, $feeId, totpCodeForDemoSecret(intdiv(time(), 30) - 20))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'INVALID_TWO_FACTOR_CODE');

    assertFeeStillActive($feeId);
});

it('locks the deactivation after 5 wrong codes, even with a correct code', function (): void {
    $feeId = insertFeeToDeactivate();
    foreach (range(1, 5) as $attempt) {
        deactivateFee($this, $feeId, totpCodeForDemoSecret(intdiv(time(), 30) - 20))
            ->assertJsonPath('code', 'INVALID_TWO_FACTOR_CODE');
    }

    deactivateFee($this, $feeId)
        ->assertTooManyRequests()
        ->assertJsonPath('code', 'TOO_MANY_TWO_FACTOR_ATTEMPTS');

    assertFeeStillActive($feeId);
});

it('rejects deactivating a fee that is already inactive', function (): void {
    $feeId = insertFeeToDeactivate(['active' => false]);

    deactivateFee($this, $feeId)
        ->assertStatus(409)
        ->assertJsonPath('code', 'FEE_ALREADY_INACTIVE')
        ->assertJsonPath('message', 'The fee is already inactive.');

    expect(DB::table('audit_system')->where('action', 'fee_deactivated')->count())->toBe(0);
});

it('returns 404 for an unknown fee or an id that is not a uuid', function (): void {
    deactivateFee($this, (string) Str::uuid7())
        ->assertNotFound()
        ->assertJsonPath('code', 'FEE_NOT_FOUND');

    deactivateFee($this, 'not-a-uuid')->assertNotFound();
});

it('rejects an invalid code format', function (?string $code): void {
    $feeId = insertFeeToDeactivate();

    $this->withToken($this->token)->postJson("/api/v1/admin/fees/{$feeId}/deactivate", ['code' => $code])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['code']);

    assertFeeStillActive($feeId);
})->with([
    'missing code' => [null],
    'code with 5 digits' => ['12345'],
    'code with letters' => ['abcdef'],
]);

it('rejects requests without a token', function (): void {
    $feeId = insertFeeToDeactivate();

    $this->postJson("/api/v1/admin/fees/{$feeId}/deactivate", ['code' => '123456'])
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');

    assertFeeStillActive($feeId);
});

it('rejects tokens without the admin ability', function (): void {
    $feeId = insertFeeToDeactivate();
    $token = $this->admin->createToken('two-factor', ['two-factor'], now()->addHour())->plainTextToken;

    deactivateFee($this, $feeId, token: $token)
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');

    assertFeeStillActive($feeId);
});

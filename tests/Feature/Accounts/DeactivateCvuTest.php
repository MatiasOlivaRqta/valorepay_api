<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

const DEACTIVATE_CVU_CUSTOMER_ID = '1c8f4b63-4f2e-4d8b-8b66-3a7a2e1d9f22';
const DEACTIVATE_CVU_OTHER_CUSTOMER_ID = '2d9a5c74-5a3f-4e9c-9c77-4b8b3f2eaa33';
const DEACTIVATE_CVU_CVU_ID = '01890a5d-ac96-774b-bcce-b302099a8101';

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
        'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    foreach ([DEACTIVATE_CVU_CUSTOMER_ID => 'acme', DEACTIVATE_CVU_OTHER_CUSTOMER_ID => 'other'] as $id => $name) {
        DB::table('customers')->insert([
            'id' => $id,
            'email' => $name.'@valorepay.test',
            'type' => 'B',
            'nick' => $name,
            'active' => true,
            'transfer' => true,
            'is_pep' => false,
        ]);
    }
});

function seedDeactivateCvu(bool $active): void
{
    DB::table('cvus')->insert([
        'id' => DEACTIVATE_CVU_CVU_ID,
        'customer_id' => DEACTIVATE_CVU_CUSTOMER_ID,
        'provider' => 'A',
        'cvu' => '0000123400000000000011',
        'alias' => 'old.alias',
        'balance' => 0,
        'active' => $active,
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);
}

function deactivateCvuUrl(string $customerId = DEACTIVATE_CVU_CUSTOMER_ID): string
{
    return '/api/v1/admin/customers/'.$customerId.'/cvus/'.DEACTIVATE_CVU_CVU_ID.'/deactivate';
}

function deactivateCvu(?string $code = null, string $customerId = DEACTIVATE_CVU_CUSTOMER_ID): TestResponse
{
    return test()->withToken(test()->token)->postJson(deactivateCvuUrl($customerId), [
        'code' => $code ?? totpCodeForDemoSecret(intdiv(time(), 30)),
    ]);
}

function deactivateCvuRowIsActive(): bool
{
    return (bool) DB::table('cvus')->where('id', DEACTIVATE_CVU_CVU_ID)->value('active');
}

it('returns 200 and deactivates the CVU', function (): void {
    seedDeactivateCvu(true);

    deactivateCvu()
        ->assertOk()
        ->assertJsonPath('message', 'CVU deactivated.')
        ->assertJsonPath('data.id', DEACTIVATE_CVU_CVU_ID)
        ->assertJsonPath('data.active', false);

    expect(deactivateCvuRowIsActive())->toBeFalse()
        ->and(DB::table('audit_system')->where('action', 'cvu_deactivated')->count())->toBe(1);
});

it('returns 422 INVALID_TWO_FACTOR_CODE and keeps the CVU active', function (): void {
    seedDeactivateCvu(true);

    deactivateCvu(totpCodeForDemoSecret(intdiv(time(), 30) - 20))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'INVALID_TWO_FACTOR_CODE');

    expect(deactivateCvuRowIsActive())->toBeTrue()
        ->and(DB::table('audit_system')->where('action', 'cvu_deactivated')->count())->toBe(0);
});

it('returns 422 VALIDATION_ERROR without a code', function (): void {
    seedDeactivateCvu(true);

    test()->withToken(test()->token)->postJson(deactivateCvuUrl(), [])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['code']);

    expect(deactivateCvuRowIsActive())->toBeTrue();
});

it('returns 409 CVU_ALREADY_INACTIVE', function (): void {
    seedDeactivateCvu(false);

    deactivateCvu()
        ->assertStatus(409)
        ->assertJsonPath('code', 'CVU_ALREADY_INACTIVE');

    expect(DB::table('audit_system')->where('action', 'cvu_deactivated')->count())->toBe(0);
});

it('returns 409 CUSTOMER_DEACTIVATED when the customer is deactivated', function (): void {
    seedDeactivateCvu(true);
    DB::table('customers')->where('id', DEACTIVATE_CVU_CUSTOMER_ID)->update(['deleted_at' => '2026-11-01 10:00:00']);

    deactivateCvu()
        ->assertStatus(409)
        ->assertJsonPath('code', 'CUSTOMER_DEACTIVATED');

    expect(deactivateCvuRowIsActive())->toBeTrue();
});

it('returns 404 CVU_NOT_FOUND for a CVU of another customer', function (): void {
    seedDeactivateCvu(true);

    deactivateCvu(customerId: DEACTIVATE_CVU_OTHER_CUSTOMER_ID)
        ->assertNotFound()
        ->assertJsonPath('code', 'CVU_NOT_FOUND');

    expect(deactivateCvuRowIsActive())->toBeTrue();
});

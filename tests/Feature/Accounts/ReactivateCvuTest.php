<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

const REACTIVATE_CVU_CUSTOMER_ID = '1c8f4b63-4f2e-4d8b-8b66-3a7a2e1d9f22';
const REACTIVATE_CVU_OTHER_CUSTOMER_ID = '2d9a5c74-5a3f-4e9c-9c77-4b8b3f2eaa33';
const REACTIVATE_CVU_CVU_ID = '01890a5d-ac96-774b-bcce-b302099a8101';

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    foreach ([REACTIVATE_CVU_CUSTOMER_ID => 'acme', REACTIVATE_CVU_OTHER_CUSTOMER_ID => 'other'] as $id => $name) {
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

function seedReactivateCvu(bool $active): void
{
    DB::table('cvus')->insert([
        'id' => REACTIVATE_CVU_CVU_ID,
        'customer_id' => REACTIVATE_CVU_CUSTOMER_ID,
        'provider' => 'A',
        'cvu' => '0000123400000000000011',
        'alias' => 'old.alias',
        'balance' => 0,
        'active' => $active,
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);
}

function reactivateCvuUrl(string $customerId = REACTIVATE_CVU_CUSTOMER_ID): string
{
    return '/api/v1/admin/customers/'.$customerId.'/cvus/'.REACTIVATE_CVU_CVU_ID.'/reactivate';
}

function reactivateCvu(string $customerId = REACTIVATE_CVU_CUSTOMER_ID): TestResponse
{
    return test()->withToken(test()->token)->postJson(reactivateCvuUrl($customerId));
}

function reactivateCvuRowIsActive(): bool
{
    return (bool) DB::table('cvus')->where('id', REACTIVATE_CVU_CVU_ID)->value('active');
}

it('returns 200 and reactivates the CVU', function (): void {
    seedReactivateCvu(false);

    reactivateCvu()
        ->assertOk()
        ->assertJsonPath('message', 'CVU reactivated.')
        ->assertJsonPath('data.id', REACTIVATE_CVU_CVU_ID)
        ->assertJsonPath('data.active', true);

    expect(reactivateCvuRowIsActive())->toBeTrue()
        ->and(DB::table('audit_system')->where('action', 'cvu_reactivated')->count())->toBe(1);
});

it('returns 409 CVU_ALREADY_ACTIVE', function (): void {
    seedReactivateCvu(true);

    reactivateCvu()
        ->assertStatus(409)
        ->assertJsonPath('code', 'CVU_ALREADY_ACTIVE');

    expect(DB::table('audit_system')->where('action', 'cvu_reactivated')->count())->toBe(0);
});

it('returns 409 CUSTOMER_DEACTIVATED when the customer is deactivated', function (): void {
    seedReactivateCvu(false);
    DB::table('customers')->where('id', REACTIVATE_CVU_CUSTOMER_ID)->update(['deleted_at' => '2026-11-01 10:00:00']);

    reactivateCvu()
        ->assertStatus(409)
        ->assertJsonPath('code', 'CUSTOMER_DEACTIVATED');

    expect(reactivateCvuRowIsActive())->toBeFalse();
});

it('returns 404 CVU_NOT_FOUND for a CVU of another customer', function (): void {
    seedReactivateCvu(false);

    reactivateCvu(REACTIVATE_CVU_OTHER_CUSTOMER_ID)
        ->assertNotFound()
        ->assertJsonPath('code', 'CVU_NOT_FOUND');

    expect(reactivateCvuRowIsActive())->toBeFalse();
});

it('returns 401 without a token and 403 with a client token', function (): void {
    seedReactivateCvu(false);
    $clientToken = $this->admin->createToken('client', ['client'], now()->addHour())->plainTextToken;

    $this->postJson(reactivateCvuUrl())
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
    $this->withToken($clientToken)->postJson(reactivateCvuUrl())
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');

    expect(reactivateCvuRowIsActive())->toBeFalse();
});

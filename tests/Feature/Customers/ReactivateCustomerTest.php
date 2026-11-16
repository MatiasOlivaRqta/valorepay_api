<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

const REACTIVATION_CUSTOMER_ID = '5c2e8f14-7a3b-4d6e-9f01-2b3c4d5e6f70';

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    DB::table('customers')->insert([
        'id' => REACTIVATION_CUSTOMER_ID,
        'email' => 'acme@valorepay.test',
        'active' => false,
        'transfer' => false,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Acme',
        'deleted_at' => '2026-11-01 09:00:00',
    ]);
});

function reactivationUrl(string $customerId = REACTIVATION_CUSTOMER_ID): string
{
    return "/api/v1/admin/customers/{$customerId}/reactivate";
}

it('reactivates the customer and shows it again in the default list', function (): void {
    $response = $this->withToken($this->token)->patchJson(reactivationUrl());

    $response->assertOk()
        ->assertJsonPath('message', 'Customer reactivated.')
        ->assertJsonPath('data.id', REACTIVATION_CUSTOMER_ID)
        ->assertJsonPath('data.deleted_at', null)
        ->assertJsonPath('data.active', true)
        ->assertJsonPath('data.transfer', true);
    $this->assertDatabaseHas('customers', ['id' => REACTIVATION_CUSTOMER_ID, 'active' => true, 'transfer' => true, 'deleted_at' => null]);
    $this->withToken($this->token)->getJson('/api/v1/admin/customers')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', REACTIVATION_CUSTOMER_ID);
});

it('records the reactivation with the customer and the previous and new values', function (): void {
    $this->withToken($this->token)->patchJson(reactivationUrl())->assertOk();

    $entry = DB::table('audit_system')->where('action', 'customer_reactivated')->sole();

    expect($entry->actor_type)->toBe('admin')
        ->and($entry->actor_id)->toBe($this->admin->id)
        ->and($entry->target_type)->toBe('customer')
        ->and($entry->target_id)->toBe(REACTIVATION_CUSTOMER_ID)
        ->and(json_decode($entry->old_values, true))->toBe(['active' => false, 'transfer' => false, 'deleted' => true])
        ->and(json_decode($entry->new_values, true))->toBe(['active' => true, 'transfer' => true, 'deleted' => false]);
});

it('returns 409 CUSTOMER_NOT_DEACTIVATED for a customer that is not deactivated without changing anything', function (): void {
    DB::table('customers')->where('id', REACTIVATION_CUSTOMER_ID)->update(['deleted_at' => null]);

    $response = $this->withToken($this->token)->patchJson(reactivationUrl());

    $response->assertConflict()->assertJsonPath('code', 'CUSTOMER_NOT_DEACTIVATED');
    $this->assertDatabaseHas('customers', ['id' => REACTIVATION_CUSTOMER_ID, 'active' => false, 'transfer' => false]);
    expect(DB::table('audit_system')->where('action', 'customer_reactivated')->count())->toBe(0);
});

it('returns 404 CUSTOMER_NOT_FOUND for an unknown customer', function (): void {
    $response = $this->withToken($this->token)->patchJson(reactivationUrl('9d4c1b7e-1a2b-4c3d-8e9f-0a1b2c3d4e5f'));

    $response->assertNotFound()->assertJsonPath('code', 'CUSTOMER_NOT_FOUND');
    expect(DB::table('audit_system')->count())->toBe(0);
});

it('rejects requests without a token or with a limited token', function (): void {
    $this->patchJson(reactivationUrl())->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');

    $limitedToken = $this->admin->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;
    $this->withToken($limitedToken)->patchJson(reactivationUrl())->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');

    expect(DB::table('customers')->where('id', REACTIVATION_CUSTOMER_ID)->value('deleted_at'))->toStartWith('2026-11-01 09:00:00');
});

function seedReactivationCvu(string $id, string $number): void
{
    DB::table('cvus')->insert([
        'id' => $id,
        'customer_id' => REACTIVATION_CUSTOMER_ID,
        'provider' => 'A',
        'cvu' => $number,
        'alias' => null,
        'balance' => 0,
        'active' => true,
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);
}

function reactivationCvu(string $id): object
{
    return DB::table('cvus')->where('id', $id)->first(['active', 'deactivated_at']);
}

it('reactivates the CVUs deactivated with the customer and keeps manual and closed ones as they were', function (): void {
    DB::table('customers')->where('id', REACTIVATION_CUSTOMER_ID)->update(['active' => true, 'transfer' => true, 'deleted_at' => null]);
    $receiveOnly = '01890a5d-ac96-774b-bcce-b302099a8301';
    $manual = '01890a5d-ac96-774b-bcce-b302099a8302';
    $closed = '01890a5d-ac96-774b-bcce-b302099a8303';
    seedReactivationCvu($receiveOnly, '0000123400000000000031');
    seedReactivationCvu($manual, '0000123400000000000032');
    seedReactivationCvu($closed, '0000123400000000000033');
    DB::table('cvus')->where('id', $manual)->update(['active' => false]);
    DB::table('cvus')->where('id', $closed)->update(['active' => false, 'deactivated_at' => '2026-11-10 10:00:00']);

    $this->withToken($this->token)->deleteJson('/api/v1/admin/customers/'.REACTIVATION_CUSTOMER_ID, ['cvu_fate' => 'receive_only'])->assertOk();
    expect((bool) reactivationCvu($receiveOnly)->active)->toBeFalse();

    $this->withToken($this->token)->patchJson(reactivationUrl())->assertOk();

    expect((bool) reactivationCvu($receiveOnly)->active)->toBeTrue()
        ->and((bool) reactivationCvu($manual)->active)->toBeFalse()
        ->and((bool) reactivationCvu($closed)->active)->toBeFalse()
        ->and(reactivationCvu($closed)->deactivated_at)->not->toBeNull()
        ->and(DB::table('audit_system')->where('action', 'cvu_reactivated')->where('target_id', $receiveOnly)->count())->toBe(1);
});

<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

const DEACTIVATION_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    DB::table('customers')->insert([
        'id' => DEACTIVATION_CUSTOMER_ID,
        'email' => 'acme@valorepay.test',
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Acme',
    ]);
});

function deactivationUrl(string $customerId = DEACTIVATION_CUSTOMER_ID): string
{
    return "/api/v1/admin/customers/{$customerId}";
}

it('deactivates the customer, hides it from the default list and shows it with the deleted filter', function (): void {
    $response = $this->withToken($this->token)->deleteJson(deactivationUrl());

    $response->assertOk()
        ->assertJsonPath('message', 'Customer deactivated.')
        ->assertJsonPath('data.id', DEACTIVATION_CUSTOMER_ID);
    expect($response->json('data.deleted_at'))->not->toBeNull();
    $response->assertJsonPath('data.active', false)->assertJsonPath('data.transfer', false);
    $this->assertDatabaseHas('customers', ['id' => DEACTIVATION_CUSTOMER_ID, 'active' => false, 'transfer' => false]);
    $this->withToken($this->token)->getJson('/api/v1/admin/customers')->assertJsonCount(0, 'data');
    $this->withToken($this->token)->getJson('/api/v1/admin/customers?deleted=only')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', DEACTIVATION_CUSTOMER_ID);
});

it('records the deactivation with the customer and the deleted values', function (): void {
    $this->withToken($this->token)->deleteJson(deactivationUrl())->assertOk();

    $entry = DB::table('audit_system')->where('action', 'customer_deactivated')->sole();

    expect($entry->actor_type)->toBe('admin')
        ->and($entry->actor_id)->toBe($this->admin->id)
        ->and($entry->target_type)->toBe('customer')
        ->and($entry->target_id)->toBe(DEACTIVATION_CUSTOMER_ID)
        ->and(json_decode($entry->old_values, true))->toBe(['active' => true, 'transfer' => true, 'deleted' => false])
        ->and(json_decode($entry->new_values, true))->toBe(['active' => false, 'transfer' => false, 'deleted' => true]);
});

it('returns 409 CUSTOMER_ALREADY_DEACTIVATED for a deactivated customer without recording anything', function (): void {
    DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->update(['deleted_at' => '2026-11-01 09:00:00']);

    $response = $this->withToken($this->token)->deleteJson(deactivationUrl());

    $response->assertConflict()->assertJsonPath('code', 'CUSTOMER_ALREADY_DEACTIVATED');
    expect(DB::table('audit_system')->where('action', 'customer_deactivated')->count())->toBe(0)
        ->and(DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->value('deleted_at'))->toStartWith('2026-11-01 09:00:00');
});

it('returns 404 CUSTOMER_NOT_FOUND for an unknown customer', function (): void {
    $response = $this->withToken($this->token)->deleteJson(deactivationUrl('9d4c1b7e-1a2b-4c3d-8e9f-0a1b2c3d4e5f'));

    $response->assertNotFound()->assertJsonPath('code', 'CUSTOMER_NOT_FOUND');
    expect(DB::table('audit_system')->count())->toBe(0);
});

it('rejects requests without a token or with a limited token', function (): void {
    $this->deleteJson(deactivationUrl())->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');

    $limitedToken = $this->admin->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;
    $this->withToken($limitedToken)->deleteJson(deactivationUrl())->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');

    expect(DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->value('deleted_at'))->toBeNull();
});

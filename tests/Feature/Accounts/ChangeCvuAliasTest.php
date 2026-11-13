<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

const CHANGE_ALIAS_CUSTOMER_ID = '1c8f4b63-4f2e-4d8b-8b66-3a7a2e1d9f22';
const CHANGE_ALIAS_OTHER_CUSTOMER_ID = '2d9a5c74-5a3f-4e9c-9c77-4b8b3f2eaa33';
const CHANGE_ALIAS_CVU_ID = '01890a5d-ac96-774b-bcce-b302099a8101';

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    foreach ([CHANGE_ALIAS_CUSTOMER_ID => 'acme', CHANGE_ALIAS_OTHER_CUSTOMER_ID => 'other'] as $id => $name) {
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
    DB::table('cvus')->insert([
        'id' => CHANGE_ALIAS_CVU_ID,
        'customer_id' => CHANGE_ALIAS_CUSTOMER_ID,
        'provider' => 'A',
        'cvu' => '0000123400000000000011',
        'alias' => 'old.alias',
        'balance' => 0,
        'active' => true,
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);
    config([
        'banks.base_url' => 'https://bank.test',
        'banks.bank_a.api_key' => 'test-bank-a-key',
        'banks.psp_code' => '1234',
    ]);
    Http::preventStrayRequests();
});

/** @param array<string, mixed> $responses */
function fakeChangeAliasBank(array $responses = []): void
{
    Http::fake([
        'bank.test/api/v1/banks/a/accounts/alias/*' => Http::response(['message' => 'Not found', 'data' => null, 'code' => 'NOT_FOUND'], 404),
        'bank.test/api/v1/banks/a/cvus/*/alias' => Http::response(['message' => 'Alias assigned', 'data' => null], 200),
        ...$responses,
    ]);
}

/** @param array<string, mixed> $body */
function changeCvuAlias(array $body, string $customerId = CHANGE_ALIAS_CUSTOMER_ID): TestResponse
{
    return test()->withToken(test()->token)->putJson('/api/v1/admin/customers/'.$customerId.'/cvus/'.CHANGE_ALIAS_CVU_ID.'/alias', $body);
}

it('returns 200 with the new alias', function (): void {
    fakeChangeAliasBank();

    changeCvuAlias(['alias' => 'new.alias'])
        ->assertOk()
        ->assertJsonPath('message', 'CVU alias changed.')
        ->assertJsonPath('data.alias', 'new.alias');

    expect(DB::table('cvus')->where('id', CHANGE_ALIAS_CVU_ID)->value('alias'))->toBe('new.alias')
        ->and(DB::table('audit_system')->where('action', 'cvu_alias_changed')->count())->toBe(1);
});

it('returns 409 ALIAS_ALREADY_TAKEN and keeps the alias', function (): void {
    fakeChangeAliasBank([
        'bank.test/api/v1/banks/a/cvus/*/alias' => Http::response(['message' => 'The alias is already taken.', 'data' => null, 'code' => 'ALIAS_ALREADY_TAKEN'], 409),
    ]);

    changeCvuAlias(['alias' => 'new.alias'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'ALIAS_ALREADY_TAKEN');

    expect(DB::table('cvus')->where('id', CHANGE_ALIAS_CVU_ID)->value('alias'))->toBe('old.alias');
});

it('returns 422 for an invalid format', function (): void {
    fakeChangeAliasBank();

    changeCvuAlias(['alias' => 'NO'])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrorFor('alias', 'errors');

    Http::assertNothingSent();
});

it('returns 404 for a CVU of another customer', function (): void {
    fakeChangeAliasBank();

    changeCvuAlias(['alias' => 'new.alias'], CHANGE_ALIAS_OTHER_CUSTOMER_ID)
        ->assertNotFound()
        ->assertJsonPath('code', 'CVU_NOT_FOUND');

    expect(DB::table('cvus')->where('id', CHANGE_ALIAS_CVU_ID)->value('alias'))->toBe('old.alias');
    Http::assertNothingSent();
});

it('returns 401 without a token and 403 with a client token', function (): void {
    fakeChangeAliasBank();
    $clientToken = $this->admin->createToken('client', ['client'], now()->addHour())->plainTextToken;
    $url = '/api/v1/admin/customers/'.CHANGE_ALIAS_CUSTOMER_ID.'/cvus/'.CHANGE_ALIAS_CVU_ID.'/alias';

    $this->putJson($url, ['alias' => 'new.alias'])->assertUnauthorized();
    $this->withToken($clientToken)->putJson($url, ['alias' => 'new.alias'])->assertForbidden();

    expect(DB::table('cvus')->where('id', CHANGE_ALIAS_CVU_ID)->value('alias'))->toBe('old.alias');
});

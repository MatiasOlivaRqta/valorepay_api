<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

const OPEN_CVU_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';
const OPEN_CVU_NUMBER = '0000123400123456789012';

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    DB::table('customers')->insert([
        'id' => OPEN_CVU_CUSTOMER_ID,
        'email' => 'acme@valorepay.test',
        'type' => 'B',
        'nick' => 'Acme',
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
    ]);
    DB::table('customer_docs')->insert([
        'id' => '9c1d2e3f-4a5b-4c6d-8e7f-0a1b2c3d4e5f',
        'customer_id' => OPEN_CVU_CUSTOMER_ID,
        'type' => 'TAXID',
        'doc' => '30500010912',
    ]);
    config([
        'banks.base_url' => 'https://bank.test',
        'banks.bank_a.api_key' => 'test-bank-a-key',
        'banks.psp_code' => '1234',
    ]);
    Http::preventStrayRequests();
});

/** @param array<string, mixed> $responses */
function fakeOpenCvuBank(array $responses = []): void
{
    Http::fake([
        'bank.test/api/v1/banks/a/accounts/alias/*' => Http::response(['message' => 'Not found', 'data' => null, 'code' => 'NOT_FOUND'], 404),
        'bank.test/api/v1/banks/a/cvus' => Http::response(['message' => 'CVU created', 'data' => ['cvu' => OPEN_CVU_NUMBER]], 201),
        'bank.test/api/v1/banks/a/cvus/*/alias' => Http::response(['message' => 'Alias assigned', 'data' => null], 200),
        ...$responses,
    ]);
}

/** @param array<string, mixed> $body */
function requestCvu(array $body = []): TestResponse
{
    return test()->withToken(test()->token)->postJson('/api/v1/admin/customers/'.OPEN_CVU_CUSTOMER_ID.'/cvus', $body);
}

it('opens a CVU with a generated alias for an active customer and records it in the audit log', function (): void {
    DB::table('cvus')->insert([
        'id' => '01890a5d-ac96-774b-bcce-b302099a8057',
        'customer_id' => OPEN_CVU_CUSTOMER_ID,
        'provider' => 'A',
        'cvu' => '0000123400000000000011',
        'alias' => 'rio.mesa.nube',
        'balance' => 0,
        'active' => true,
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);
    fakeOpenCvuBank();

    $response = requestCvu();

    $response->assertCreated()
        ->assertJsonPath('message', 'CVU created.')
        ->assertJsonPath('data.cvu', OPEN_CVU_NUMBER)
        ->assertJsonPath('data.provider', 'A')
        ->assertJsonPath('data.balance', 0)
        ->assertJsonPath('data.active', true);
    expect($response->json('data.alias'))->toMatch('/\A[a-z]{4,6}\.[a-z]{4,6}\.[a-z]{4,6}\z/')
        ->and(DB::table('cvus')->where('customer_id', OPEN_CVU_CUSTOMER_ID)->count())->toBe(2);
    $this->withToken($this->token)->getJson('/api/v1/admin/customers/'.OPEN_CVU_CUSTOMER_ID.'/cvus')
        ->assertJsonPath('data.0.cvu', OPEN_CVU_NUMBER);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://bank.test/api/v1/banks/a/cvus'
        && $request['ownerName'] === 'Acme'
        && $request['cuit'] === '30500010912'
        && $request['personType'] === 'J');
    $this->assertDatabaseHas('audit_system', [
        'actor_id' => $this->admin->id,
        'action' => 'cvu_opened',
        'target_type' => 'cvu',
        'target_id' => $response->json('data.id'),
    ]);
    expect(DB::table('audit_system')->where('action', 'cvu_opened')->value('new_values'))->not->toContain('30500010912');
});

it('opens a CVU with the given alias when it is free', function (): void {
    fakeOpenCvuBank();

    requestCvu(['alias' => 'acme.pagos'])
        ->assertCreated()
        ->assertJsonPath('data.alias', 'acme.pagos');

    expect(DB::table('cvus')->where('customer_id', OPEN_CVU_CUSTOMER_ID)->value('alias'))->toBe('acme.pagos');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://bank.test/api/v1/banks/a/cvus/'.OPEN_CVU_NUMBER.'/alias'
        && $request['alias'] === 'acme.pagos');
});

it('returns 409 ALIAS_ALREADY_TAKEN and creates nothing when the given alias is taken', function (): void {
    fakeOpenCvuBank([
        'bank.test/api/v1/banks/a/accounts/alias/*' => Http::response(['message' => 'CVU found', 'data' => ['cvu' => '0000123400000000000099']], 200),
    ]);

    requestCvu(['alias' => 'acme.pagos'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'ALIAS_ALREADY_TAKEN');

    expect(DB::table('cvus')->count())->toBe(0);
    Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
});

it('returns 422 VALIDATION_ERROR for an invalid alias', function (string $alias): void {
    fakeOpenCvuBank();

    requestCvu(['alias' => $alias])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR');

    expect(DB::table('cvus')->count())->toBe(0);
    Http::assertNothingSent();
})->with([
    'too short' => ['acme'],
    'too long' => ['acme.pagos.argentina.sa'],
    'uppercase' => ['Acme.Pagos'],
    'invalid characters' => ['acme_pagos!'],
]);

it('returns 409 CUSTOMER_NOT_ACTIVE for an inactive or deleted customer without calling the bank', function (array $changes): void {
    DB::table('customers')->where('id', OPEN_CVU_CUSTOMER_ID)->update($changes);
    fakeOpenCvuBank();

    requestCvu()
        ->assertStatus(409)
        ->assertJsonPath('code', 'CUSTOMER_NOT_ACTIVE');

    expect(DB::table('cvus')->count())->toBe(0);
    Http::assertNothingSent();
})->with([
    'inactive' => [['active' => false]],
    'deleted' => [['deleted_at' => '2026-11-01 10:00:00']],
]);

it('returns 409 CUSTOMER_WITHOUT_TAX_ID for an active customer without CUIT without calling the bank', function (): void {
    DB::table('customer_docs')->where('customer_id', OPEN_CVU_CUSTOMER_ID)->delete();
    fakeOpenCvuBank();

    requestCvu()
        ->assertStatus(409)
        ->assertJsonPath('code', 'CUSTOMER_WITHOUT_TAX_ID');

    expect(DB::table('cvus')->count())->toBe(0);
    Http::assertNothingSent();
});

it('returns 404 CUSTOMER_NOT_FOUND for an unknown customer', function (): void {
    fakeOpenCvuBank();

    $this->withToken($this->token)->postJson('/api/v1/admin/customers/01890a5d-ac96-774b-bcce-b302099a8000/cvus')
        ->assertNotFound()
        ->assertJsonPath('code', 'CUSTOMER_NOT_FOUND');

    Http::assertNothingSent();
});

it('returns 502 BANK_UNAVAILABLE and saves nothing when both banks fail', function (): void {
    fakeOpenCvuBank([
        'bank.test/api/v1/banks/a/cvus' => Http::response(['message' => 'Bank down', 'data' => null, 'code' => 'BANK_DOWN'], 503),
        'bank.test/api/v1/banks/b/cvus' => Http::response(['message' => 'Bank down', 'data' => null, 'code' => 'BANK_DOWN'], 503),
    ]);

    requestCvu()
        ->assertStatus(502)
        ->assertJsonPath('code', 'BANK_UNAVAILABLE');

    expect(DB::table('cvus')->count())->toBe(0)
        ->and(DB::table('audit_system')->where('action', 'cvu_opened')->count())->toBe(0);
});

it('returns 502 BANK_UNAVAILABLE and saves nothing when the bank cannot be reached to check the alias', function (): void {
    fakeOpenCvuBank([
        'bank.test/api/v1/banks/a/accounts/alias/*' => fn () => throw new ConnectionException('Connection refused'),
        'bank.test/api/v1/banks/b/accounts/alias/*' => fn () => throw new ConnectionException('Connection refused'),
    ]);

    requestCvu(['alias' => 'acme.pagos'])
        ->assertStatus(502)
        ->assertJsonPath('code', 'BANK_UNAVAILABLE');

    expect(DB::table('cvus')->count())->toBe(0);
});

it('creates the CVU with the given alias at bank B when bank A is down', function (): void {
    fakeOpenCvuBank([
        'bank.test/api/v1/banks/a/*' => fn () => throw new ConnectionException('Connection refused'),
        'bank.test/api/v1/banks/b/accounts/alias/*' => Http::response(['message' => 'Not found', 'data' => null, 'code' => 'NOT_FOUND'], 404),
        'bank.test/api/v1/banks/b/cvus' => Http::response(['message' => 'CVU created', 'data' => ['cvu' => OPEN_CVU_NUMBER]], 201),
        'bank.test/api/v1/banks/b/cvus/*/alias' => Http::response(['message' => 'Alias assigned', 'data' => null], 200),
    ]);

    requestCvu(['alias' => 'acme.pagos'])
        ->assertCreated()
        ->assertJsonPath('data.alias', 'acme.pagos');

    expect(DB::table('cvus')->where('customer_id', OPEN_CVU_CUSTOMER_ID)->value('alias'))->toBe('acme.pagos');
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://bank.test/api/v1/banks/b/cvus/'.OPEN_CVU_NUMBER.'/alias'
        && $request['alias'] === 'acme.pagos');
});

it('returns 409 ALIAS_ALREADY_TAKEN when bank A is down and bank B reports the alias as taken', function (): void {
    fakeOpenCvuBank([
        'bank.test/api/v1/banks/a/*' => fn () => throw new ConnectionException('Connection refused'),
        'bank.test/api/v1/banks/b/accounts/alias/*' => Http::response(['message' => 'CVU found', 'data' => ['cvu' => '0000123400000000000099']], 200),
    ]);

    requestCvu(['alias' => 'acme.pagos'])
        ->assertStatus(409)
        ->assertJsonPath('code', 'ALIAS_ALREADY_TAKEN');

    expect(DB::table('cvus')->count())->toBe(0);
    Http::assertNotSent(fn (Request $request): bool => $request->method() === 'POST');
});

function insertFailedPendingCvu(): void
{
    DB::table('pending_cvus')->insert([
        'customer_id' => OPEN_CVU_CUSTOMER_ID,
        'status' => 'failed',
        'attempts' => 6,
        'last_attempt_at' => '2026-11-16 10:00:00',
    ]);
}

function customerCvuCreationFailed(): bool
{
    $customer = collect(test()->withToken(test()->token)->getJson('/api/v1/admin/customers')->json('data'))
        ->firstWhere('id', OPEN_CVU_CUSTOMER_ID);

    return $customer['cvu_creation_failed'];
}

it('hides the pending CVU warning from the CVU list after opening a CVU manually', function (): void {
    insertFailedPendingCvu();
    fakeOpenCvuBank();

    requestCvu()->assertCreated();

    $this->withToken($this->token)->getJson('/api/v1/admin/customers/'.OPEN_CVU_CUSTOMER_ID.'/cvus')
        ->assertOk()
        ->assertJsonPath('meta.pending_cvu', null);
});

it('removes the CVU missing tag from the customer list after opening a CVU manually', function (): void {
    insertFailedPendingCvu();
    fakeOpenCvuBank();

    requestCvu()->assertCreated();

    expect(customerCvuCreationFailed())->toBeFalse();
});

it('keeps the pending CVU warning and tag when opening the CVU fails at the bank', function (): void {
    insertFailedPendingCvu();
    fakeOpenCvuBank([
        'bank.test/api/v1/banks/a/cvus' => Http::response(['message' => 'Bank down', 'data' => null, 'code' => 'BANK_DOWN'], 503),
        'bank.test/api/v1/banks/b/cvus' => Http::response(['message' => 'Bank down', 'data' => null, 'code' => 'BANK_DOWN'], 503),
    ]);

    requestCvu()->assertStatus(502);

    $this->withToken($this->token)->getJson('/api/v1/admin/customers/'.OPEN_CVU_CUSTOMER_ID.'/cvus')
        ->assertOk()
        ->assertJsonPath('meta.pending_cvu.status', 'failed');
    expect(customerCvuCreationFailed())->toBeTrue();
});

it('rejects unauthenticated and client-token requests', function (): void {
    fakeOpenCvuBank();
    $clientToken = $this->admin->createToken('client', ['client'], now()->addHour())->plainTextToken;

    $this->postJson('/api/v1/admin/customers/'.OPEN_CVU_CUSTOMER_ID.'/cvus')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
    $this->withToken($clientToken)->postJson('/api/v1/admin/customers/'.OPEN_CVU_CUSTOMER_ID.'/cvus')
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');

    expect(DB::table('cvus')->count())->toBe(0);
    Http::assertNothingSent();
});

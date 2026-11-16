<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use ValorePay\Accounts\Infrastructure\Queue\RetryCustomerCvuJob;

uses(RefreshDatabase::class);

const PASSWORD_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';
const PASSWORD_PLAIN_TOKEN = 'plain-password-token';
const PASSWORD_TOKEN_HASH = 'ec9c4007c9699f26f3b104a06a6fa26aed4430d477c80d5f2a9f2b1390c3b77a';

beforeEach(function (): void {
    $this->freezeTime();
    DB::table('customers')->insert([
        'id' => PASSWORD_CUSTOMER_ID,
        'email' => 'acme@valorepay.test',
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Acme',
        'password_token' => PASSWORD_TOKEN_HASH,
        'password_token_expires_at' => now()->addMinutes(10),
    ]);
});

function storedCustomer(): object
{
    return DB::table('customers')->where('id', PASSWORD_CUSTOMER_ID)->first();
}

it('creates the password with a valid token', function (): void {
    $response = $this->postJson('/api/v1/client/password', ['token' => PASSWORD_PLAIN_TOKEN, 'password' => 'abcdef12']);

    $response->assertOk()->assertJsonPath('message', 'Password created.')->assertJsonPath('data', null);
    $customer = storedCustomer();
    expect($customer->password)->not->toBe('abcdef12')
        ->and(Hash::check('abcdef12', $customer->password))->toBeTrue()
        ->and($customer->password_token)->toBeNull()
        ->and($customer->password_token_expires_at)->toBeNull();
});

it('rejects a token that was already used', function (): void {
    $this->postJson('/api/v1/client/password', ['token' => PASSWORD_PLAIN_TOKEN, 'password' => 'abcdef12'])->assertOk();
    $firstHash = storedCustomer()->password;

    $response = $this->postJson('/api/v1/client/password', ['token' => PASSWORD_PLAIN_TOKEN, 'password' => 'other1234']);

    $response->assertUnprocessable()->assertJsonPath('code', 'INVALID_PASSWORD_TOKEN');
    expect(storedCustomer()->password)->toBe($firstHash);
});

it('rejects an expired or unknown token without changes', function (string $token, int $minutesLater): void {
    $this->travel($minutesLater)->minutes();

    $response = $this->postJson('/api/v1/client/password', ['token' => $token, 'password' => 'abcdef12']);

    $response->assertUnprocessable()->assertJsonPath('code', 'INVALID_PASSWORD_TOKEN');
    expect(storedCustomer()->password)->toBeNull()
        ->and(storedCustomer()->password_token)->toBe(PASSWORD_TOKEN_HASH);
})->with([
    'expired token' => [PASSWORD_PLAIN_TOKEN, 11],
    'unknown token' => ['unknown-token', 0],
]);

it('rejects an invalid password and keeps the token', function (array $payload): void {
    $response = $this->postJson('/api/v1/client/password', $payload);

    $response->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_ERROR');
    expect(storedCustomer()->password)->toBeNull()
        ->and(storedCustomer()->password_token)->toBe(PASSWORD_TOKEN_HASH);
})->with([
    'too short' => [['token' => PASSWORD_PLAIN_TOKEN, 'password' => 'abc123']],
    'no number' => [['token' => PASSWORD_PLAIN_TOKEN, 'password' => 'abcdefgh']],
    'no letter' => [['token' => PASSWORD_PLAIN_TOKEN, 'password' => '12345678']],
    'missing token' => [['password' => 'abcdef12']],
]);

it('creates a password with letters outside ASCII', function (): void {
    $this->postJson('/api/v1/client/password', ['token' => PASSWORD_PLAIN_TOKEN, 'password' => 'ñññññññ1'])->assertOk();

    expect(Hash::check('ñññññññ1', storedCustomer()->password))->toBeTrue();
});

it('rejects the token of a deleted customer', function (): void {
    DB::table('customers')->where('id', PASSWORD_CUSTOMER_ID)->update(['deleted_at' => now()]);

    $response = $this->postJson('/api/v1/client/password', ['token' => PASSWORD_PLAIN_TOKEN, 'password' => 'abcdef12']);

    $response->assertUnprocessable()->assertJsonPath('code', 'INVALID_PASSWORD_TOKEN');
    expect(storedCustomer()->password)->toBeNull();
});

function givenCustomerTaxId(): void
{
    DB::table('customer_docs')->insert([
        'id' => '9c1d2e3f-4a5b-4c6d-8e7f-0a1b2c3d4e5f',
        'customer_id' => PASSWORD_CUSTOMER_ID,
        'type' => 'TAXID',
        'doc' => '30500010912',
    ]);
}

function fakeBank(int $createStatus = 201, int $bankBCreateStatus = 201): void
{
    config([
        'banks.base_url' => 'https://bank.test',
        'banks.bank_a.api_key' => 'test-bank-a-key',
        'banks.bank_b.api_key' => 'test-bank-b-key',
        'banks.psp_code' => '1234',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'bank.test/api/v1/banks/a/cvus?cuit=*' => Http::response(['message' => 'CVUs found', 'data' => []], 200),
        'bank.test/api/v1/banks/a/cvus' => Http::response(['message' => 'CVU created', 'data' => ['cvu' => '0000123400123456789012']], $createStatus),
        'bank.test/api/v1/banks/b/cvus' => Http::response(['message' => 'CVU created', 'data' => ['cvu' => '0000567800123456789012']], $bankBCreateStatus),
        'bank.test/api/v1/banks/*/cvus/*/alias' => Http::response(['message' => 'Alias assigned', 'data' => null], 200),
    ]);
}

it("creates the customer's CVU with alias when they create their password", function (): void {
    givenCustomerTaxId();
    fakeBank();

    $this->postJson('/api/v1/client/password', ['token' => PASSWORD_PLAIN_TOKEN, 'password' => 'abcdef12'])->assertOk();

    $cvu = DB::table('cvus')->where('customer_id', PASSWORD_CUSTOMER_ID)->sole();
    expect($cvu->provider)->toBe('A')
        ->and($cvu->cvu)->toBe('0000123400123456789012')
        ->and($cvu->alias)->toMatch('/\A[a-z]{4,6}\.[a-z]{4,6}\.[a-z]{4,6}\z/')
        ->and((int) $cvu->balance)->toBe(0)
        ->and((bool) $cvu->active)->toBeTrue()
        ->and($cvu->deactivated_at)->toBeNull();
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://bank.test/api/v1/banks/a/cvus'
        && $request->hasHeader('X-Api-Key', 'test-bank-a-key')
        && $request['ownerName'] === 'Acme'
        && $request['cuit'] === '30500010912'
        && $request['personType'] === 'J'
        && $request['pspCode'] === '1234');
});

it('creates the password and records a pending CVU when both banks are down', function (): void {
    Queue::fake();
    givenCustomerTaxId();
    fakeBank(createStatus: 503, bankBCreateStatus: 503);

    $this->postJson('/api/v1/client/password', ['token' => PASSWORD_PLAIN_TOKEN, 'password' => 'abcdef12'])->assertOk();

    expect(Hash::check('abcdef12', storedCustomer()->password))->toBeTrue();
    $this->assertDatabaseMissing('cvus', ['customer_id' => PASSWORD_CUSTOMER_ID]);
    $this->assertDatabaseHas('pending_cvus', ['customer_id' => PASSWORD_CUSTOMER_ID, 'status' => 'pending', 'attempts' => 1]);
    Queue::assertPushed(RetryCustomerCvuJob::class, fn (RetryCustomerCvuJob $job): bool => $job->customerId === PASSWORD_CUSTOMER_ID
        && $job->delay === 30
        && $job->tries === 5
        && $job->backoff === [60, 120, 180, 300]);
});

it('creates the password without a CVU when the customer has no TAXID', function (): void {
    fakeBank();

    $this->postJson('/api/v1/client/password', ['token' => PASSWORD_PLAIN_TOKEN, 'password' => 'abcdef12'])->assertOk();

    expect(Hash::check('abcdef12', storedCustomer()->password))->toBeTrue();
    $this->assertDatabaseMissing('cvus', ['customer_id' => PASSWORD_CUSTOMER_ID]);
    Http::assertNothingSent();
});

it('creates the CVU in bank B when bank A is down', function (): void {
    givenCustomerTaxId();
    fakeBank(createStatus: 503);

    $this->postJson('/api/v1/client/password', ['token' => PASSWORD_PLAIN_TOKEN, 'password' => 'abcdef12'])->assertOk();

    $cvu = DB::table('cvus')->where('customer_id', PASSWORD_CUSTOMER_ID)->sole();
    expect($cvu->provider)->toBe('B')
        ->and($cvu->cvu)->toBe('0000567800123456789012');
    $this->assertDatabaseMissing('pending_cvus', ['customer_id' => PASSWORD_CUSTOMER_ID]);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://bank.test/api/v1/banks/b/cvus/0000567800123456789012/alias'
        && $request->hasHeader('X-Api-Key', 'test-bank-b-key'));
});

it('creates the CVU in bank B when bank A refuses the CUIT lookup', function (): void {
    givenCustomerTaxId();
    config([
        'banks.base_url' => 'https://bank.test',
        'banks.bank_a.api_key' => 'test-bank-a-key',
        'banks.bank_b.api_key' => 'test-bank-b-key',
        'banks.psp_code' => '1234',
    ]);
    Http::preventStrayRequests();
    Http::fake([
        'bank.test/api/v1/banks/a/*' => fn () => throw new ConnectionException('cURL error 7: Failed to connect'),
        'bank.test/api/v1/banks/b/cvus' => Http::response(['message' => 'CVU created', 'data' => ['cvu' => '0000567800123456789012']], 201),
        'bank.test/api/v1/banks/b/cvus/*/alias' => Http::response(['message' => 'Alias assigned', 'data' => null], 200),
    ]);

    $this->postJson('/api/v1/client/password', ['token' => PASSWORD_PLAIN_TOKEN, 'password' => 'abcdef12'])->assertOk();

    $cvu = DB::table('cvus')->where('customer_id', PASSWORD_CUSTOMER_ID)->sole();
    expect($cvu->provider)->toBe('B')
        ->and($cvu->cvu)->toBe('0000567800123456789012');
    $this->assertDatabaseMissing('pending_cvus', ['customer_id' => PASSWORD_CUSTOMER_ID]);
});

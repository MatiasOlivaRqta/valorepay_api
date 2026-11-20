<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\CustomerModel;

uses(RefreshDatabase::class);

const TRANSFER_SOURCE_CVU = '0000123400000000000011';
const TRANSFER_DESTINATION_CVU = '0000123400000000000099';
const TRANSFER_DESTINATION_ALIAS = 'sol.arena.puerto';
const TRANSFER_DESTINATION_CUIT = '20123456786';

function insertTransferCustomer(string $email): CustomerModel
{
    $id = (string) Str::uuid7();
    DB::table('customers')->insert([
        'id' => $id,
        'email' => $email,
        'type' => 'B',
        'nick' => 'Acme',
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
    ]);
    $customer = CustomerModel::query()->findOrFail($id);
    $customer->update(['two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    return $customer;
}

function insertTransferCvu(string $customerId, string $cvu, int $balance, string $provider = 'A'): string
{
    $id = (string) Str::uuid7();
    DB::table('cvus')->insert([
        'id' => $id,
        'customer_id' => $customerId,
        'provider' => $provider,
        'cvu' => $cvu,
        'alias' => null,
        'balance' => $balance,
        'active' => true,
        'created_at' => '2026-11-01 10:00:00',
        'updated_at' => '2026-11-01 10:00:00',
    ]);

    return $id;
}

function validTransferTotp(): string
{
    return totpCodeForDemoSecret(intdiv(time(), 30));
}

/** @param array<string, mixed> $body */
function postTransfer(mixed $test, string $token, array $body, ?string $idempotencyKey = 'key-1'): TestResponse
{
    app('auth')->forgetGuards();

    $headers = $idempotencyKey === null ? [] : ['Idempotency-Key' => $idempotencyKey];

    return $test->withCredentials()->withUnencryptedCookie('client_token', $token)
        ->postJson('/api/v1/client/transfers', $body, $headers);
}

function transferDestinationAccount(): array
{
    return ['message' => 'Account found', 'data' => [
        'cvu' => TRANSFER_DESTINATION_CVU,
        'alias' => TRANSFER_DESTINATION_ALIAS,
        'ownerName' => 'Juan Perez',
        'cuit' => TRANSFER_DESTINATION_CUIT,
        'personType' => 'F',
        'bank' => 'B',
        'closedAt' => null,
    ]];
}

function transferBankResponse(string $status): array
{
    return ['message' => 'Transfer created', 'data' => [
        'id' => '0194f0aa-0000-7000-8000-000000000001',
        'status' => $status,
        'originCvu' => TRANSFER_SOURCE_CVU,
        'destinationCvu' => TRANSFER_DESTINATION_CVU,
        'destinationCuit' => TRANSFER_DESTINATION_CUIT,
        'amount' => 40000,
        'concept' => 'VAR',
        'description' => null,
        'createdAt' => '2026-11-20T10:00:00.000Z',
    ]];
}

function fakeTransferBank(mixed $transferResponse): void
{
    Http::preventStrayRequests();
    Http::fake([
        'bank.test/api/v1/banks/a/accounts/cvu/'.TRANSFER_DESTINATION_CVU => Http::response(transferDestinationAccount(), 200),
        'bank.test/api/v1/banks/a/accounts/alias/'.TRANSFER_DESTINATION_ALIAS => Http::response(transferDestinationAccount(), 200),
        'bank.test/api/v1/banks/a/accounts/*' => Http::response(['message' => 'Not found', 'data' => null, 'code' => 'NOT_FOUND'], 404),
        'bank.test/api/v1/banks/a/transfers' => $transferResponse,
    ]);
}

function transferCvuBalance(string $cvuId): int
{
    return (int) DB::table('cvus')->where('id', $cvuId)->value('balance');
}

beforeEach(function (): void {
    config([
        'banks.base_url' => 'https://bank.test',
        'banks.bank_a.api_key' => 'test-bank-a-key',
        'banks.bank_b.api_key' => 'test-bank-b-key',
    ]);
    $this->customer = insertTransferCustomer('acme@valorepay.test');
    $this->token = $this->customer->createToken('client', ['client'], now()->addHour())->plainTextToken;
    $this->sourceCvuId = insertTransferCvu($this->customer->id, TRANSFER_SOURCE_CVU, 100000);
    $this->body = fn (array $overrides = []): array => [
        'source_cvu_id' => $this->sourceCvuId,
        'destination' => TRANSFER_DESTINATION_CVU,
        'amount_in_cents' => 40000,
        'totp_code' => validTransferTotp(),
        ...$overrides,
    ];
});

it('sends a transfer to a CVU, lowers the balance and records balanced ledger entries', function (): void {
    fakeTransferBank(Http::response(transferBankResponse('PENDING'), 202));

    $response = postTransfer($this, $this->token, ($this->body)());

    $response->assertCreated()
        ->assertJsonPath('message', 'Transfer sent.')
        ->assertJsonPath('data.status', 'sent')
        ->assertJsonPath('data.source_cvu_id', $this->sourceCvuId)
        ->assertJsonPath('data.destination_cvu', TRANSFER_DESTINATION_CVU)
        ->assertJsonPath('data.amount_in_cents', 40000);
    expect(transferCvuBalance($this->sourceCvuId))->toBe(60000)
        ->and((int) DB::table('ledger_entries')->sum('amount_in_cents'))->toBe(0)
        ->and(DB::table('ledger_entries')->where('account', 'cvu:'.$this->sourceCvuId)->sum('amount_in_cents'))->toEqual(-40000)
        ->and(DB::table('ledger_entries')->where('account', 'bank_settlement_A')->sum('amount_in_cents'))->toEqual(40000);
    Http::assertSent(fn ($request) => $request->url() === 'https://bank.test/api/v1/banks/a/transfers'
        && $request['originCvu'] === TRANSFER_SOURCE_CVU
        && $request['destinationCvu'] === TRANSFER_DESTINATION_CVU
        && $request['destinationCuit'] === TRANSFER_DESTINATION_CUIT
        && $request['amount'] === 40000
        && $request->hasHeader('Idempotency-Key')
        && $request->hasHeader('X-Api-Key', 'test-bank-a-key'));
});

it('sends a transfer to an alias', function (): void {
    fakeTransferBank(Http::response(transferBankResponse('COMPLETED'), 201));

    postTransfer($this, $this->token, ($this->body)(['destination' => TRANSFER_DESTINATION_ALIAS]))
        ->assertCreated()
        ->assertJsonPath('data.status', 'sent')
        ->assertJsonPath('data.destination_cvu', TRANSFER_DESTINATION_CVU)
        ->assertJsonPath('data.destination_alias', TRANSFER_DESTINATION_ALIAS);
    expect(transferCvuBalance($this->sourceCvuId))->toBe(60000);
});

it('rejects an amount of zero without changing the balance', function (): void {
    fakeTransferBank(Http::response(transferBankResponse('PENDING'), 202));

    postTransfer($this, $this->token, ($this->body)(['amount_in_cents' => 0]))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR');
    expect(transferCvuBalance($this->sourceCvuId))->toBe(100000);
});

it('rejects an amount above the balance without changing it', function (): void {
    fakeTransferBank(Http::response(transferBankResponse('PENDING'), 202));

    postTransfer($this, $this->token, ($this->body)(['amount_in_cents' => 100001]))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'INSUFFICIENT_BALANCE');
    expect(transferCvuBalance($this->sourceCvuId))->toBe(100000)
        ->and(DB::table('ledger_entries')->count())->toBe(0);
    Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/transfers'));
});

it('rejects a destination that does not exist without changing the balance', function (): void {
    fakeTransferBank(Http::response(transferBankResponse('PENDING'), 202));

    postTransfer($this, $this->token, ($this->body)(['destination' => 'no.existe.nunca']))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'DESTINATION_NOT_FOUND');
    expect(transferCvuBalance($this->sourceCvuId))->toBe(100000)
        ->and(DB::table('transfers')->count())->toBe(0);
});

it('rejects a wrong TOTP code without changing the balance', function (): void {
    fakeTransferBank(Http::response(transferBankResponse('PENDING'), 202));

    postTransfer($this, $this->token, ($this->body)(['totp_code' => '000000']))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'INVALID_TWO_FACTOR_CODE');
    expect(transferCvuBalance($this->sourceCvuId))->toBe(100000);
    Http::assertNothingSent();
});

it('reverses the debit and marks the transfer failed when the bank rejects it', function (): void {
    fakeTransferBank(Http::response(['message' => 'Insufficient funds', 'data' => null, 'code' => 'INSUFFICIENT_FUNDS'], 422));

    postTransfer($this, $this->token, ($this->body)())
        ->assertUnprocessable()
        ->assertJsonPath('code', 'TRANSFER_REJECTED');
    expect(transferCvuBalance($this->sourceCvuId))->toBe(100000)
        ->and(DB::table('transfers')->value('status'))->toBe('failed')
        ->and((int) DB::table('ledger_entries')->where('account', 'cvu:'.$this->sourceCvuId)->sum('amount_in_cents'))->toBe(0)
        ->and(DB::table('ledger_entries')->count())->toBe(4);
});

it('keeps the transfer pending with the money debited when the bank times out', function (): void {
    fakeTransferBank(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

    postTransfer($this, $this->token, ($this->body)())
        ->assertAccepted()
        ->assertJsonPath('data.status', 'pending');
    expect(transferCvuBalance($this->sourceCvuId))->toBe(60000)
        ->and(DB::table('transfers')->value('status'))->toBe('pending');
});

it("returns not found for another customer's CVU", function (): void {
    fakeTransferBank(Http::response(transferBankResponse('PENDING'), 202));
    $other = insertTransferCustomer('other@valorepay.test');
    $otherCvuId = insertTransferCvu($other->id, '0000123400000000000077', 100000);

    postTransfer($this, $this->token, ($this->body)(['source_cvu_id' => $otherCvuId]))
        ->assertNotFound()
        ->assertJsonPath('code', 'CVU_NOT_FOUND');
    expect(transferCvuBalance($otherCvuId))->toBe(100000);
});

it('rejects requests without a session', function (): void {
    $this->postJson('/api/v1/client/transfers', [], ['Idempotency-Key' => 'key-1'])
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('rejects an admin token', function (): void {
    $admin = AdminModel::create(['name' => 'Demo Admin', 'email' => 'admin@valorepay.test', 'password' => 'correct-password']);
    $adminToken = $admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;

    $this->withToken($adminToken)->postJson('/api/v1/client/transfers', [], ['Idempotency-Key' => 'key-1'])
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

it('requires an Idempotency-Key header', function (): void {
    fakeTransferBank(Http::response(transferBankResponse('PENDING'), 202));

    postTransfer($this, $this->token, ($this->body)(), null)
        ->assertBadRequest()
        ->assertJsonPath('code', 'IDEMPOTENCY_KEY_REQUIRED');
    expect(transferCvuBalance($this->sourceCvuId))->toBe(100000);
});

it('returns the same result and makes a single transfer when the same request is retried', function (): void {
    fakeTransferBank(Http::response(transferBankResponse('PENDING'), 202));
    $body = ($this->body)();

    $first = postTransfer($this, $this->token, $body);
    $second = postTransfer($this, $this->token, $body);

    $first->assertCreated();
    $second->assertCreated()->assertJsonPath('data', $first->json('data'));
    expect(DB::table('transfers')->count())->toBe(1)
        ->and(transferCvuBalance($this->sourceCvuId))->toBe(60000);
    Http::assertSentCount(2);
});

it('rejects the same Idempotency-Key with a different body', function (): void {
    fakeTransferBank(Http::response(transferBankResponse('PENDING'), 202));

    postTransfer($this, $this->token, ($this->body)())->assertCreated();
    postTransfer($this, $this->token, ($this->body)(['amount_in_cents' => 1000]))
        ->assertConflict()
        ->assertJsonPath('code', 'IDEMPOTENCY_KEY_REUSED');
    expect(DB::table('transfers')->count())->toBe(1)
        ->and(transferCvuBalance($this->sourceCvuId))->toBe(60000);
});

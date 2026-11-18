<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

const DEACTIVATION_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';
const DEACTIVATION_CVU_ID = '01890a5d-ac96-774b-bcce-b302099a8201';
const DEACTIVATION_CVU_NUMBER = '0000123400000000000021';
const RECEIVE_ONLY_BODY = ['cvu_fate' => 'receive_only'];

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
        'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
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
    DB::table('cvus')->insert([
        'id' => DEACTIVATION_CVU_ID,
        'customer_id' => DEACTIVATION_CUSTOMER_ID,
        'provider' => 'B',
        'cvu' => DEACTIVATION_CVU_NUMBER,
        'alias' => 'acme.alias',
        'balance' => 0,
        'active' => true,
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);
    config([
        'banks.base_url' => 'https://bank.test',
        'banks.bank_a.api_key' => 'test-bank-a-key',
        'banks.bank_b.api_key' => 'test-bank-b-key',
    ]);
    Http::preventStrayRequests();
});

function deactivationUrl(string $customerId = DEACTIVATION_CUSTOMER_ID): string
{
    return "/api/v1/admin/customers/{$customerId}";
}

it('deactivates the customer and keeps it in the default list as deactivated', function (): void {
    $response = $this->withToken($this->token)->deleteJson(deactivationUrl(), RECEIVE_ONLY_BODY);

    $response->assertOk()
        ->assertJsonPath('message', 'Customer deactivated.')
        ->assertJsonPath('data.id', DEACTIVATION_CUSTOMER_ID);
    expect($response->json('data.deleted_at'))->not->toBeNull();
    $response->assertJsonPath('data.active', false)->assertJsonPath('data.transfer', false);
    $this->assertDatabaseHas('customers', ['id' => DEACTIVATION_CUSTOMER_ID, 'active' => false, 'transfer' => false]);
    $this->withToken($this->token)->getJson('/api/v1/admin/customers')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', DEACTIVATION_CUSTOMER_ID);
    $this->withToken($this->token)->getJson('/api/v1/admin/customers?status=deactivated')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', DEACTIVATION_CUSTOMER_ID);
});

it('records the deactivation with the customer and the deleted values', function (): void {
    $this->withToken($this->token)->deleteJson(deactivationUrl(), RECEIVE_ONLY_BODY)->assertOk();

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

    $response = $this->withToken($this->token)->deleteJson(deactivationUrl(), RECEIVE_ONLY_BODY);

    $response->assertConflict()->assertJsonPath('code', 'CUSTOMER_ALREADY_DEACTIVATED');
    expect(DB::table('audit_system')->where('action', 'customer_deactivated')->count())->toBe(0)
        ->and(DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->value('deleted_at'))->toStartWith('2026-11-01 09:00:00');
});

it('returns 409 CUSTOMER_NOT_ACTIVE and changes nothing when the customer is pending activation (receive-only)', function (): void {
    DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->update(['active' => false, 'transfer' => false]);

    $this->withToken($this->token)->deleteJson(deactivationUrl(), RECEIVE_ONLY_BODY)
        ->assertConflict()
        ->assertJsonPath('code', 'CUSTOMER_NOT_ACTIVE')
        ->assertJsonPath('message', 'Only active customers can be deactivated.')
        ->assertJsonPath('data', null);

    expect(DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->value('deleted_at'))->toBeNull()
        ->and((bool) deactivationCvu()->active)->toBeTrue()
        ->and(DB::table('audit_system')->count())->toBe(0);
    Http::assertNothingSent();
});

it('returns 404 CUSTOMER_NOT_FOUND for an unknown customer', function (): void {
    $response = $this->withToken($this->token)->deleteJson(deactivationUrl('9d4c1b7e-1a2b-4c3d-8e9f-0a1b2c3d4e5f'), RECEIVE_ONLY_BODY);

    $response->assertNotFound()->assertJsonPath('code', 'CUSTOMER_NOT_FOUND');
    expect(DB::table('audit_system')->count())->toBe(0);
});

it('rejects requests without a token or with a limited token', function (): void {
    $this->deleteJson(deactivationUrl(), RECEIVE_ONLY_BODY)->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');

    $limitedToken = $this->admin->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;
    $this->withToken($limitedToken)->deleteJson(deactivationUrl(), RECEIVE_ONLY_BODY)->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');

    expect(DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->value('deleted_at'))->toBeNull();
});

function fakeDeactivationBank(int $status = 200): void
{
    Http::fake([
        'bank.test/api/v1/banks/b/cvus/'.DEACTIVATION_CVU_NUMBER.'/close' => Http::response(['message' => 'CVU closed', 'data' => null], $status),
    ]);
}

function deactivationCvu(): object
{
    return DB::table('cvus')->where('id', DEACTIVATION_CVU_ID)->first(['active', 'deactivated_at']);
}

function closeBody(?string $code = null): array
{
    return ['cvu_fate' => 'close', 'code' => $code ?? totpCodeForDemoSecret(intdiv(time(), 30))];
}

it('deactivates the customer and leaves the CVUs receive-only', function (): void {
    $this->withToken($this->token)->deleteJson(deactivationUrl(), RECEIVE_ONLY_BODY)->assertOk();

    expect((bool) deactivationCvu()->active)->toBeFalse()
        ->and(deactivationCvu()->deactivated_at)->toBeNull()
        ->and(DB::table('audit_system')->where('action', 'cvu_deactivated')->count())->toBe(1);
    Http::assertNothingSent();
});

it('deactivates the customer and closes the CVUs in the bank with TOTP', function (): void {
    fakeDeactivationBank();

    $this->withToken($this->token)->deleteJson(deactivationUrl(), closeBody())->assertOk();

    expect(DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->value('deleted_at'))->not->toBeNull()
        ->and(deactivationCvu()->deactivated_at)->not->toBeNull()
        ->and(DB::table('audit_system')->where('action', 'cvu_closed')->count())->toBe(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://bank.test/api/v1/banks/b/cvus/'.DEACTIVATION_CVU_NUMBER.'/close');
});

it('returns 409 CUSTOMER_NOT_ACTIVE without closing CVUs at the bank when the customer is pending activation (close)', function (): void {
    DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->update(['active' => false, 'transfer' => false]);
    fakeDeactivationBank();

    $this->withToken($this->token)->deleteJson(deactivationUrl(), closeBody())
        ->assertConflict()
        ->assertJsonPath('code', 'CUSTOMER_NOT_ACTIVE');

    expect(DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->value('deleted_at'))->toBeNull()
        ->and(deactivationCvu()->deactivated_at)->toBeNull()
        ->and(DB::table('audit_system')->count())->toBe(0);
    Http::assertNothingSent();
});

it('returns 422 INVALID_TWO_FACTOR_CODE on close with a wrong TOTP and changes nothing', function (): void {
    fakeDeactivationBank();

    $this->withToken($this->token)->deleteJson(deactivationUrl(), closeBody(totpCodeForDemoSecret(intdiv(time(), 30) - 20)))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'INVALID_TWO_FACTOR_CODE');

    expect(DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->value('deleted_at'))->toBeNull()
        ->and(deactivationCvu()->deactivated_at)->toBeNull();
    Http::assertNothingSent();
});

it('returns 502 BANK_UNAVAILABLE on close when the bank is down and keeps the customer active', function (): void {
    fakeDeactivationBank(503);

    $this->withToken($this->token)->deleteJson(deactivationUrl(), closeBody())
        ->assertStatus(502)
        ->assertJsonPath('code', 'BANK_UNAVAILABLE');

    expect(DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->value('deleted_at'))->toBeNull()
        ->and((bool) DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->value('active'))->toBeTrue()
        ->and(deactivationCvu()->deactivated_at)->toBeNull()
        ->and(DB::table('audit_system')->where('action', 'customer_deactivated')->count())->toBe(0);
});

it('returns 422 VALIDATION_ERROR without cvu_fate or a close without code', function (array $body): void {
    $this->withToken($this->token)->deleteJson(deactivationUrl(), $body)
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR');

    expect(DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->value('deleted_at'))->toBeNull();
})->with([
    'no cvu_fate' => [[]],
    'unknown cvu_fate' => [['cvu_fate' => 'archive']],
    'close without code' => [['cvu_fate' => 'close']],
]);

it('returns 409 CUSTOMER_DEACTIVATION_IN_PROGRESS while another permanent deactivation holds the lock', function (): void {
    fakeDeactivationBank();
    $lock = Cache::lock('customer-deactivation:'.DEACTIVATION_CUSTOMER_ID, 60);
    $lock->get();

    $this->withToken($this->token)->deleteJson(deactivationUrl(), closeBody())
        ->assertConflict()
        ->assertJsonPath('code', 'CUSTOMER_DEACTIVATION_IN_PROGRESS');

    expect(DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->value('deleted_at'))->toBeNull()
        ->and(deactivationCvu()->deactivated_at)->toBeNull();
    Http::assertNothingSent();
    $lock->release();
});

it('deactivates and closes on retry after a bank failure', function (): void {
    Http::fake([
        'bank.test/api/v1/banks/b/cvus/'.DEACTIVATION_CVU_NUMBER.'/close' => Http::sequence()
            ->push(['message' => 'Unavailable', 'data' => null], 503)
            ->push(['message' => 'CVU closed', 'data' => null], 200),
    ]);

    $this->withToken($this->token)->deleteJson(deactivationUrl(), closeBody())->assertStatus(502);
    $this->withToken($this->token)->deleteJson(deactivationUrl(), closeBody(totpCodeForDemoSecret(intdiv(time(), 30) + 1)))->assertOk();

    expect(DB::table('customers')->where('id', DEACTIVATION_CUSTOMER_ID)->value('deleted_at'))->not->toBeNull()
        ->and(deactivationCvu()->deactivated_at)->not->toBeNull();
});

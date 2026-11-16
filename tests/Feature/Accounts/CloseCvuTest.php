<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

const CLOSE_CVU_CUSTOMER_ID = '1c8f4b63-4f2e-4d8b-8b66-3a7a2e1d9f22';
const CLOSE_CVU_OTHER_CUSTOMER_ID = '2d9a5c74-5a3f-4e9c-9c77-4b8b3f2eaa33';
const CLOSE_CVU_CVU_ID = '01890a5d-ac96-774b-bcce-b302099a8101';
const CLOSE_CVU_NUMBER = '0000123400000000000011';

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
        'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    foreach ([CLOSE_CVU_CUSTOMER_ID => 'acme', CLOSE_CVU_OTHER_CUSTOMER_ID => 'other'] as $id => $name) {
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
    config([
        'banks.base_url' => 'https://bank.test',
        'banks.bank_a.api_key' => 'test-bank-a-key',
        'banks.bank_b.api_key' => 'test-bank-b-key',
    ]);
    Http::preventStrayRequests();
});

function seedCloseCvu(bool $active = true, ?string $closedAt = null): void
{
    DB::table('cvus')->insert([
        'id' => CLOSE_CVU_CVU_ID,
        'customer_id' => CLOSE_CVU_CUSTOMER_ID,
        'provider' => 'B',
        'cvu' => CLOSE_CVU_NUMBER,
        'alias' => 'old.alias',
        'balance' => 5000,
        'active' => $active,
        'deactivated_at' => $closedAt,
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);
}

function fakeCloseBank(int $status = 200): void
{
    Http::fake([
        'bank.test/api/v1/banks/b/cvus/'.CLOSE_CVU_NUMBER.'/close' => $status === 409
            ? Http::response(['message' => 'CVU already closed', 'data' => null, 'code' => 'CVU_ALREADY_CLOSED'], 409)
            : Http::response(['message' => 'CVU closed', 'data' => null], $status),
    ]);
}

function closeCvu(?string $code = null, string $customerId = CLOSE_CVU_CUSTOMER_ID): TestResponse
{
    return test()->withToken(test()->token)->postJson('/api/v1/admin/customers/'.$customerId.'/cvus/'.CLOSE_CVU_CVU_ID.'/close', [
        'code' => $code ?? totpCodeForDemoSecret(intdiv(time(), 30)),
    ]);
}

function closedAtOfCvu(): ?string
{
    return DB::table('cvus')->where('id', CLOSE_CVU_CVU_ID)->value('deactivated_at');
}

it('closes the CVU, records the audit entry and lists it with closed_at', function (): void {
    seedCloseCvu();
    fakeCloseBank();

    closeCvu()
        ->assertOk()
        ->assertJsonPath('message', 'CVU closed.')
        ->assertJsonPath('data.id', CLOSE_CVU_CVU_ID)
        ->assertJsonPath('data.active', false);

    expect(closedAtOfCvu())->not->toBeNull()
        ->and(DB::table('audit_system')->where('action', 'cvu_closed')->count())->toBe(1);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://bank.test/api/v1/banks/b/cvus/'.CLOSE_CVU_NUMBER.'/close'
        && $request->hasHeader('X-Api-Key', 'test-bank-b-key'));

    $list = test()->withToken(test()->token)->getJson('/api/v1/admin/customers/'.CLOSE_CVU_CUSTOMER_ID.'/cvus')->assertOk();
    expect($list->json('data.0.closed_at'))->toBeString();
});

it('closes a deactivated CVU of a deactivated customer', function (): void {
    seedCloseCvu(active: false);
    DB::table('customers')->where('id', CLOSE_CVU_CUSTOMER_ID)->update(['deleted_at' => '2026-11-01 10:00:00']);
    fakeCloseBank();

    closeCvu()->assertOk();

    expect(closedAtOfCvu())->not->toBeNull();
});

it('closes the CVU when the bank says it is already closed', function (): void {
    seedCloseCvu();
    fakeCloseBank(409);

    closeCvu()->assertOk();

    expect(closedAtOfCvu())->not->toBeNull();
});

it('returns 409 CVU_ALREADY_CLOSED when it is already closed', function (): void {
    seedCloseCvu(active: false, closedAt: '2026-11-10 10:00:00');
    fakeCloseBank();

    closeCvu()
        ->assertStatus(409)
        ->assertJsonPath('code', 'CVU_ALREADY_CLOSED');

    Http::assertNothingSent();
});

it('returns 422 INVALID_TWO_FACTOR_CODE and changes nothing', function (): void {
    seedCloseCvu();
    fakeCloseBank();

    closeCvu(totpCodeForDemoSecret(intdiv(time(), 30) - 20))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'INVALID_TWO_FACTOR_CODE');

    expect(closedAtOfCvu())->toBeNull();
    Http::assertNothingSent();
});

it('returns 502 BANK_UNAVAILABLE when the bank is down and changes nothing', function (): void {
    seedCloseCvu();
    fakeCloseBank(503);

    closeCvu()
        ->assertStatus(502)
        ->assertJsonPath('code', 'BANK_UNAVAILABLE');

    expect(closedAtOfCvu())->toBeNull()
        ->and((bool) DB::table('cvus')->where('id', CLOSE_CVU_CVU_ID)->value('active'))->toBeTrue()
        ->and(DB::table('audit_system')->where('action', 'cvu_closed')->count())->toBe(0);
});

it('returns 404 CVU_NOT_FOUND for a CVU of another customer', function (): void {
    seedCloseCvu();
    fakeCloseBank();

    closeCvu(customerId: CLOSE_CVU_OTHER_CUSTOMER_ID)
        ->assertNotFound()
        ->assertJsonPath('code', 'CVU_NOT_FOUND');

    expect(closedAtOfCvu())->toBeNull();
    Http::assertNothingSent();
});

it('rejects unauthenticated and client-token requests', function (): void {
    seedCloseCvu();
    fakeCloseBank();
    $clientToken = $this->admin->createToken('client', ['client'], now()->addHour())->plainTextToken;
    $url = '/api/v1/admin/customers/'.CLOSE_CVU_CUSTOMER_ID.'/cvus/'.CLOSE_CVU_CVU_ID.'/close';

    $this->postJson($url, ['code' => '123456'])
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
    $this->withToken($clientToken)->postJson($url, ['code' => '123456'])
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');

    expect(closedAtOfCvu())->toBeNull();
    Http::assertNothingSent();
});

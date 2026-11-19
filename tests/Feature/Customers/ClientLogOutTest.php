<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\CustomerModel;

uses(RefreshDatabase::class);

function insertLogOutCustomer(string $id, string $email): CustomerModel
{
    DB::table('customers')->insert([
        'id' => $id,
        'email' => $email,
        'password' => Hash::make('correct-password'),
        'type' => 'B',
        'nick' => 'Acme',
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
    ]);

    return CustomerModel::query()->findOrFail($id);
}

function clientSessionToken(CustomerModel $customer): string
{
    return $customer->createToken('client', ['client'], now()->addHour())->plainTextToken;
}

function postLogOut(mixed $test, string $token): TestResponse
{
    app('auth')->forgetGuards();

    return $test->withCredentials()->withUnencryptedCookie('client_token', $token)
        ->postJson('/api/v1/client/auth/logout');
}

function getCurrentClient(mixed $test, string $token): TestResponse
{
    app('auth')->forgetGuards();

    return $test->withCredentials()->withUnencryptedCookie('client_token', $token)
        ->getJson('/api/v1/client/me');
}

beforeEach(function (): void {
    $this->customer = insertLogOutCustomer('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11', 'acme@valorepay.test');
});

it('returns 200 "Logged out." and expires the client_token cookie', function (): void {
    $response = postLogOut($this, clientSessionToken($this->customer));

    $response->assertOk()
        ->assertExactJson(['message' => 'Logged out.', 'data' => null]);
    $cookie = $response->getCookie('client_token', false);
    expect($cookie)->not->toBeNull()
        ->and($cookie?->isCleared())->toBeTrue()
        ->and($cookie?->isHttpOnly())->toBeTrue();
});

it('rejects the current token and the token of another device after logging out', function (): void {
    $currentToken = clientSessionToken($this->customer);
    $otherDeviceToken = clientSessionToken($this->customer);

    postLogOut($this, $currentToken)->assertOk();

    foreach ([$currentToken, $otherDeviceToken] as $token) {
        getCurrentClient($this, $token)
            ->assertUnauthorized()
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }
});

it('keeps the tokens of another customer working', function (): void {
    $otherCustomer = insertLogOutCustomer('1c8a4b63-4a2f-4d8b-8b66-3a7a2e1d9f22', 'other@valorepay.test');
    $otherCustomerToken = clientSessionToken($otherCustomer);

    postLogOut($this, clientSessionToken($this->customer))->assertOk();

    getCurrentClient($this, $otherCustomerToken)
        ->assertOk()
        ->assertJsonPath('data.email', 'other@valorepay.test');
});

it('records a "logged out" audit entry with the customer, date and time, and IP', function (): void {
    $token = clientSessionToken($this->customer);
    $before = new DateTimeImmutable;

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);
    postLogOut($this, $token)->assertOk();

    $entry = DB::table('audit_system')->sole();

    expect($entry->actor_type)->toBe('customer')
        ->and($entry->actor_id)->toBe('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11')
        ->and($entry->action)->toBe('customer_logged_out')
        ->and($entry->ip_address)->toBe('203.0.113.7')
        ->and(new DateTimeImmutable($entry->occurred_at))
        ->toBeGreaterThanOrEqual($before->modify('-1 second'))
        ->toBeLessThanOrEqual((new DateTimeImmutable)->modify('+1 second'));
});

it('returns 401 UNAUTHENTICATED without a session', function (): void {
    $this->postJson('/api/v1/client/auth/logout')
        ->assertUnauthorized()
        ->assertExactJson([
            'message' => 'Unauthenticated.',
            'data' => null,
            'code' => 'UNAUTHENTICATED',
        ]);
});

it('returns 403 FORBIDDEN, keeps the session and records nothing with a two-factor token', function (): void {
    $twoFactorToken = $this->customer->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;
    $clientToken = clientSessionToken($this->customer);

    postLogOut($this, $twoFactorToken)
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');

    getCurrentClient($this, $clientToken)->assertOk();
    expect(DB::table('audit_system')->count())->toBe(0);
});

it('returns 401 UNAUTHENTICATED with an admin token', function (): void {
    $admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $adminToken = $admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;

    $this->withToken($adminToken)->postJson('/api/v1/client/auth/logout')
        ->assertUnauthorized()
        ->assertJsonPath('code', 'UNAUTHENTICATED');
});

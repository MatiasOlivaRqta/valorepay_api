<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\CustomerModel;

uses(RefreshDatabase::class);

const CLIENT_LOGIN_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';

/** @param array<string, mixed> $overrides */
function insertLogInCustomer(string $id, string $email, array $overrides = []): void
{
    DB::table('customers')->insert(array_merge([
        'id' => $id,
        'email' => $email,
        'password' => Hash::make('correct-password'),
        'type' => 'B',
        'nick' => 'Acme',
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
    ], $overrides));
}

beforeEach(function (): void {
    insertLogInCustomer(CLIENT_LOGIN_CUSTOMER_ID, 'acme@valorepay.test');
});

it('returns the setup step and sets an httpOnly client_token cookie', function (): void {
    $response = $this->postJson('/api/v1/client/auth/login', [
        'email' => 'acme@valorepay.test',
        'password' => 'correct-password',
    ]);

    $response->assertOk()
        ->assertExactJson([
            'message' => 'Two-factor authentication required.',
            'data' => ['two_factor_step' => 'setup'],
        ]);
    $cookie = $response->getCookie('client_token', false);
    expect($cookie)->not->toBeNull()
        ->and($cookie->getValue())->not->toBeEmpty()
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->isSecure())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('strict');
});

it('returns the challenge step for a customer with two-factor', function (): void {
    CustomerModel::query()->findOrFail(CLIENT_LOGIN_CUSTOMER_ID)->update(['two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $response = $this->postJson('/api/v1/client/auth/login', [
        'email' => 'acme@valorepay.test',
        'password' => 'correct-password',
    ]);

    $response->assertOk()->assertJsonPath('data.two_factor_step', 'challenge');
});

it('returns the same 401 INVALID_CREDENTIALS for every rejected login', function (string $email): void {
    insertLogInCustomer('1c8a4b63-4a2f-4d8b-8b66-3a7a2e1d9f22', 'inactive@valorepay.test', ['active' => false, 'transfer' => false]);
    insertLogInCustomer('2d9b5c74-5b3a-4e9c-9c77-4b8b3f2e0a33', 'nopassword@valorepay.test', ['password' => null]);

    $response = $this->postJson('/api/v1/client/auth/login', [
        'email' => $email,
        'password' => $email === 'acme@valorepay.test' ? 'wrong-password' : 'correct-password',
    ]);

    $response->assertUnauthorized()
        ->assertExactJson([
            'message' => 'Invalid credentials.',
            'data' => null,
            'code' => 'INVALID_CREDENTIALS',
        ])
        ->assertCookieMissing('client_token');
})->with([
    'wrong password' => 'acme@valorepay.test',
    'unknown email' => 'nobody@valorepay.test',
    'inactive customer' => 'inactive@valorepay.test',
    'customer without password' => 'nopassword@valorepay.test',
]);

it('returns 422 VALIDATION_ERROR when fields are missing', function (): void {
    $response = $this->postJson('/api/v1/client/auth/login', []);

    $response->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['email', 'password']);
});

it('returns 429 TOO_MANY_LOGIN_ATTEMPTS after 5 failed attempts, even with the correct password', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/client/auth/login', [
            'email' => 'acme@valorepay.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    $response = $this->postJson('/api/v1/client/auth/login', [
        'email' => 'acme@valorepay.test',
        'password' => 'correct-password',
    ]);

    $response->assertTooManyRequests()
        ->assertExactJson([
            'message' => 'Too many login attempts. Try again later.',
            'data' => null,
            'code' => 'TOO_MANY_LOGIN_ATTEMPTS',
        ]);
});

it('does not let the two-factor token access the portal', function (): void {
    $token = $this->postJson('/api/v1/client/auth/login', [
        'email' => 'acme@valorepay.test',
        'password' => 'correct-password',
    ])->getCookie('client_token', false)?->getValue();

    $this->withCredentials()->withUnencryptedCookie('client_token', (string) $token)
        ->getJson('/api/v1/client/me')
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');
});

it('does not let an admin token access the portal', function (): void {
    $admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $token = $admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/client/me')->assertUnauthorized();
});

<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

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

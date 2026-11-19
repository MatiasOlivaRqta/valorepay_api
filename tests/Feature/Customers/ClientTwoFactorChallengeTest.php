<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use ValorePay\Customers\Infrastructure\Persistence\Eloquent\CustomerModel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    DB::table('customers')->insert([
        'id' => '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11',
        'email' => 'acme@valorepay.test',
        'password' => Hash::make('correct-password'),
        'type' => 'B',
        'nick' => 'Acme',
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
    ]);
    $this->customer = CustomerModel::query()->findOrFail('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11');
    $this->customer->update(['two_factor_secret' => 'JBSWY3DPEHPK3PXP']);
    $this->twoFactorToken = $this->customer->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;
});

function postChallenge(mixed $test, string $token, string $code): TestResponse
{
    app('auth')->forgetGuards();

    return $test->withCredentials()->withUnencryptedCookie('client_token', $token)
        ->postJson('/api/v1/client/auth/two-factor', ['code' => $code]);
}

function validChallengeCode(): string
{
    return totpCodeForDemoSecret(intdiv(time(), 30));
}

function wrongChallengeCode(): string
{
    return totpCodeForDemoSecret(intdiv(time(), 30) - 20);
}

function logInAgainForChallenge(mixed $test): string
{
    app('auth')->forgetGuards();

    return (string) $test->postJson('/api/v1/client/auth/login', [
        'email' => 'acme@valorepay.test',
        'password' => 'correct-password',
    ])->assertOk()->getCookie('client_token', false)?->getValue();
}

it('logs in with a valid code and replaces the cookie with a client session', function (): void {
    $response = postChallenge($this, $this->twoFactorToken, validChallengeCode());

    $response->assertOk()
        ->assertExactJson(['message' => 'Logged in.', 'data' => null]);
    $clientToken = (string) $response->getCookie('client_token', false)?->getValue();

    app('auth')->forgetGuards();
    $this->withCredentials()->withUnencryptedCookie('client_token', $clientToken)
        ->getJson('/api/v1/client/me')
        ->assertOk();
});

it('revokes the limited token after a valid code', function (): void {
    postChallenge($this, $this->twoFactorToken, validChallengeCode())->assertOk();

    postChallenge($this, $this->twoFactorToken, validChallengeCode())->assertUnauthorized();
});

it('returns 422 INVALID_TWO_FACTOR_CODE and no client session for a wrong code', function (): void {
    $response = postChallenge($this, $this->twoFactorToken, wrongChallengeCode());

    $response->assertUnprocessable()
        ->assertExactJson([
            'message' => 'Invalid two-factor code.',
            'data' => null,
            'code' => 'INVALID_TWO_FACTOR_CODE',
        ])
        ->assertCookieMissing('client_token');
    expect(PersonalAccessToken::query()->where('name', 'client')->count())->toBe(0);
});

it('locks the code step after 5 wrong codes, even with a correct code, and revokes the limited token', function (): void {
    foreach (range(1, 5) as $attempt) {
        postChallenge($this, $this->twoFactorToken, wrongChallengeCode())->assertJsonPath('code', 'INVALID_TWO_FACTOR_CODE');
    }

    postChallenge($this, $this->twoFactorToken, validChallengeCode())
        ->assertTooManyRequests()
        ->assertExactJson([
            'message' => 'Too many wrong codes. Try again later.',
            'data' => null,
            'code' => 'TOO_MANY_TWO_FACTOR_ATTEMPTS',
        ]);
    expect(PersonalAccessToken::query()->where('name', 'client')->count())->toBe(0)
        ->and(PersonalAccessToken::query()->where('name', 'two-factor')->count())->toBe(0);
});

it('keeps the lock when the customer logs in again within 5 minutes', function (): void {
    foreach (range(1, 5) as $attempt) {
        postChallenge($this, $this->twoFactorToken, wrongChallengeCode());
    }

    $this->travel(4)->minutes();

    postChallenge($this, logInAgainForChallenge($this), validChallengeCode())
        ->assertTooManyRequests()
        ->assertJsonPath('code', 'TOO_MANY_TWO_FACTOR_ATTEMPTS');
});

it('lets the customer in with a correct code after 5 minutes', function (): void {
    foreach (range(1, 5) as $attempt) {
        postChallenge($this, $this->twoFactorToken, wrongChallengeCode());
    }

    $this->travel(5)->minutes();
    $this->travel(1)->seconds();

    postChallenge($this, logInAgainForChallenge($this), validChallengeCode())->assertOk();
});

it('returns 409 TWO_FACTOR_NOT_ENABLED for a customer without two-factor', function (): void {
    $this->customer->update(['two_factor_secret' => null]);

    postChallenge($this, $this->twoFactorToken, '123456')
        ->assertConflict()
        ->assertExactJson([
            'message' => 'Two-factor authentication is not enabled.',
            'data' => null,
            'code' => 'TWO_FACTOR_NOT_ENABLED',
        ]);
});

it('returns 403 FORBIDDEN with a client token', function (): void {
    $clientToken = $this->customer->createToken('client', ['client'], now()->addHour())->plainTextToken;

    postChallenge($this, $clientToken, validChallengeCode())
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');
});

function seedRecoveryCode(string $code): void
{
    DB::table('customer_recovery_codes')->insert([
        'id' => (string) Str::uuid(),
        'customer_id' => '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11',
        'code_hash' => Hash::make($code),
        'used_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

it('logs in with an unused recovery code', function (): void {
    seedRecoveryCode('abcde-12345');

    $response = postChallenge($this, $this->twoFactorToken, 'abcde-12345');

    $response->assertOk()
        ->assertExactJson(['message' => 'Logged in.', 'data' => null]);
    $clientToken = (string) $response->getCookie('client_token', false)?->getValue();

    app('auth')->forgetGuards();
    $this->withCredentials()->withUnencryptedCookie('client_token', $clientToken)
        ->getJson('/api/v1/client/me')
        ->assertOk();
});

it('returns 422 INVALID_TWO_FACTOR_CODE when the same recovery code is used again', function (): void {
    seedRecoveryCode('abcde-12345');
    postChallenge($this, $this->twoFactorToken, 'abcde-12345')->assertOk();

    postChallenge($this, logInAgainForChallenge($this), 'abcde-12345')
        ->assertUnprocessable()
        ->assertJsonPath('code', 'INVALID_TWO_FACTOR_CODE');
});

it('records the recovery code use with the customer, date and time, and IP', function (): void {
    seedRecoveryCode('abcde-12345');
    $before = new DateTimeImmutable;

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);
    postChallenge($this, $this->twoFactorToken, 'abcde-12345')->assertOk();

    $entry = DB::table('audit_system')->where('action', 'customer_recovery_code_used')->sole();

    expect($entry->actor_type)->toBe('customer')
        ->and($entry->actor_id)->toBe('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11')
        ->and($entry->ip_address)->toBe('203.0.113.7')
        ->and(new DateTimeImmutable($entry->occurred_at))
        ->toBeGreaterThanOrEqual($before->modify('-1 second'))
        ->toBeLessThanOrEqual((new DateTimeImmutable)->modify('+1 second'));
});

it('returns 422 VALIDATION_ERROR for a code with an invalid format', function (): void {
    postChallenge($this, $this->twoFactorToken, 'not-a-code')
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR');
});

it('counts wrong recovery codes toward the lock', function (): void {
    foreach (range(1, 5) as $attempt) {
        postChallenge($this, $this->twoFactorToken, 'zzzzz-99999')->assertJsonPath('code', 'INVALID_TWO_FACTOR_CODE');
    }

    postChallenge($this, $this->twoFactorToken, validChallengeCode())
        ->assertTooManyRequests()
        ->assertJsonPath('code', 'TOO_MANY_TWO_FACTOR_ATTEMPTS');
});

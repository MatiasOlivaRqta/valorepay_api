<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
});

it('returns a limited token that expires in 10 minutes with the setup step', function (): void {
    $this->travelTo(new DateTimeImmutable('2026-10-28 12:00:00 UTC'));

    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);

    $response->assertOk()
        ->assertJsonPath('message', 'Two-factor authentication required.')
        ->assertJsonPath('data.two_factor', 'setup')
        ->assertJsonPath('data.expires_at', '2026-10-28T12:10:00+00:00');
    expect($response->json('data.token'))->toBeString()->not->toBeEmpty();
});

it('returns the challenge step for an admin with two-factor', function (): void {
    AdminModel::query()->where('email', 'admin@valorepay.test')->first()
        ->update(['two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);

    $response->assertOk()->assertJsonPath('data.two_factor', 'challenge');
});

it('does not let the limited token access the panel', function (): void {
    $token = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ])->json('data.token');

    $this->withToken($token)->getJson('/api/v1/admin/me')
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');
});

it('returns 401 INVALID_CREDENTIALS for a wrong password', function (): void {
    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'wrong-password',
    ]);

    $response->assertUnauthorized()
        ->assertExactJson([
            'message' => 'Invalid credentials.',
            'data' => null,
            'code' => 'INVALID_CREDENTIALS',
        ]);
});

it('returns 422 VALIDATION_ERROR when fields are missing', function (): void {
    $response = $this->postJson('/api/v1/admin/auth/login', []);

    $response->assertUnprocessable()
        ->assertJsonPath('message', 'The given data was invalid.')
        ->assertJsonPath('data', null)
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['email', 'password']);
});

it('returns 422 VALIDATION_ERROR for an email the domain does not accept', function (string $email): void {
    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => $email,
        'password' => 'correct-password',
    ]);

    $response->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['email']);
})->with(['a@localhost', 'ñ@valorepay.test']);

it('includes an X-Request-Id header in the response', function (): void {
    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'wrong-password',
    ]);

    $response->assertHeader('X-Request-Id');
    expect(Str::isUuid($response->headers->get('X-Request-Id')))->toBeTrue();
});

it('returns 429 TOO_MANY_LOGIN_ATTEMPTS after 5 failed attempts, even with the correct password', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'admin@valorepay.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);

    $response->assertTooManyRequests()
        ->assertExactJson([
            'message' => 'Too many login attempts. Try again later.',
            'data' => null,
            'code' => 'TOO_MANY_LOGIN_ATTEMPTS',
        ]);
});

it('locks an email that belongs to no admin with the same response', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'unknown@valorepay.test',
            'password' => 'any-password',
        ])->assertUnauthorized();
    }

    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'unknown@valorepay.test',
        'password' => 'any-password',
    ]);

    $response->assertTooManyRequests()
        ->assertExactJson([
            'message' => 'Too many login attempts. Try again later.',
            'data' => null,
            'code' => 'TOO_MANY_LOGIN_ATTEMPTS',
        ]);
});

it('lets the admin in again once the 5 minutes have passed', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);
    $lockedAt = new DateTimeImmutable('2026-10-28 12:00:00 UTC');
    $this->travelTo($lockedAt);
    $credentials = ['email' => 'admin@valorepay.test', 'password' => 'correct-password'];

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/admin/auth/login', [...$credentials, 'password' => 'wrong-password'])
            ->assertUnauthorized();
    }

    $this->travelTo($lockedAt->modify('+4 minutes 59 seconds'));
    $this->postJson('/api/v1/admin/auth/login', $credentials)->assertTooManyRequests();

    $this->travelTo($lockedAt->modify('+5 minutes'));
    $this->postJson('/api/v1/admin/auth/login', $credentials)->assertOk();
});

it('does not lock another client IP', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'admin@valorepay.test',
            'password' => 'wrong-password',
        ])->assertUnauthorized();
    }

    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->postJson('/api/v1/admin/auth/login', [
            'email' => 'admin@valorepay.test',
            'password' => 'correct-password',
        ]);

    $response->assertOk();
});

it('starts the count again after a successful login', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);
    $credentials = ['email' => 'admin@valorepay.test', 'password' => 'correct-password'];

    foreach (range(1, 4) as $attempt) {
        $this->postJson('/api/v1/admin/auth/login', [...$credentials, 'password' => 'wrong-password'])
            ->assertUnauthorized();
    }

    $this->postJson('/api/v1/admin/auth/login', $credentials)->assertOk();

    foreach (range(1, 4) as $attempt) {
        $this->postJson('/api/v1/admin/auth/login', [...$credentials, 'password' => 'wrong-password'])
            ->assertUnauthorized();
    }

    $this->postJson('/api/v1/admin/auth/login', $credentials)->assertOk();
});

it('returns the same 401 INVALID_CREDENTIALS for an unknown email', function (): void {
    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'unknown@valorepay.test',
        'password' => 'correct-password',
    ]);

    $response->assertUnauthorized()
        ->assertExactJson([
            'message' => 'Invalid credentials.',
            'data' => null,
            'code' => 'INVALID_CREDENTIALS',
        ]);
});

it('returns 401 INVALID_CREDENTIALS for an unknown email with the Argon driver', function (): void {
    config(['hashing.driver' => 'argon2id']);

    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'unknown@valorepay.test',
        'password' => 'correct-password',
    ]);

    $response->assertUnauthorized()
        ->assertExactJson([
            'message' => 'Invalid credentials.',
            'data' => null,
            'code' => 'INVALID_CREDENTIALS',
        ]);
});

it('locks the client IP after 5 failures with different emails, even with the correct credentials', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/admin/auth/login', [
            'email' => "unknown{$attempt}@valorepay.test",
            'password' => 'any-password',
        ])->assertUnauthorized();
    }

    $response = $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);

    $response->assertTooManyRequests()
        ->assertExactJson([
            'message' => 'Too many login attempts. Try again later.',
            'data' => null,
            'code' => 'TOO_MANY_LOGIN_ATTEMPTS',
        ]);
});

it('records a "password verified" audit entry with the admin, date and time, and IP', function (): void {
    $adminId = AdminModel::query()->where('email', 'admin@valorepay.test')->value('id');
    $before = new DateTimeImmutable;

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->postJson('/api/v1/admin/auth/login', [
            'email' => 'admin@valorepay.test',
            'password' => 'correct-password',
        ])->assertOk();

    $entry = DB::table('audit_system')->sole();

    expect($entry->actor_type)->toBe('admin')
        ->and($entry->actor_id)->toBe($adminId)
        ->and($entry->action)->toBe('password_verified')
        ->and($entry->ip_address)->toBe('203.0.113.7')
        ->and(new DateTimeImmutable($entry->occurred_at))
        ->toBeGreaterThanOrEqual($before->modify('-1 second'))
        ->toBeLessThanOrEqual((new DateTimeImmutable)->modify('+1 second'));
});

it('records no audit entry for a wrong password', function (): void {
    $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'wrong-password',
    ])->assertUnauthorized();

    expect(DB::table('audit_system')->count())->toBe(0);
});

it('records the login without target or values', function (): void {
    $this->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ])->assertOk();

    $entry = DB::table('audit_system')->sole();

    expect($entry->target_type)->toBeNull()
        ->and($entry->target_id)->toBeNull()
        ->and($entry->old_values)->toBeNull()
        ->and($entry->new_values)->toBeNull();
});

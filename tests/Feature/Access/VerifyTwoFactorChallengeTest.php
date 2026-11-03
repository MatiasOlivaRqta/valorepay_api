<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
        'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
    ]);
    $this->token = $this->admin->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;
});

it('returns an admin token for the code from the app and revokes the limited token', function (): void {
    $response = $this->withToken($this->token)->postJson('/api/v1/admin/auth/two-factor', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
    ]);

    $response->assertOk()
        ->assertJsonPath('message', 'Logged in.')
        ->assertJsonStructure(['message', 'data' => ['token', 'expires_at']]);

    // The guard caches the admin between requests of the same test.
    app('auth')->forgetGuards();
    $this->withToken($response->json('data.token'))->getJson('/api/v1/admin/me')->assertOk();

    app('auth')->forgetGuards();
    $this->withToken($this->token)->postJson('/api/v1/admin/auth/two-factor', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
    ])->assertUnauthorized();
});

it('returns 422 INVALID_TWO_FACTOR_CODE and no admin token for a wrong code', function (): void {
    $response = $this->withToken($this->token)->postJson('/api/v1/admin/auth/two-factor', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30) - 20),
    ]);

    $response->assertUnprocessable()
        ->assertExactJson([
            'message' => 'Invalid two-factor code.',
            'data' => null,
            'code' => 'INVALID_TWO_FACTOR_CODE',
        ]);
    expect(PersonalAccessToken::query()->where('name', 'admin')->count())->toBe(0);
});

it('returns 409 TWO_FACTOR_NOT_ENABLED for an admin without two-factor', function (): void {
    $this->admin->update(['two_factor_secret' => null]);

    $response = $this->withToken($this->token)->postJson('/api/v1/admin/auth/two-factor', [
        'code' => '123456',
    ]);

    $response->assertConflict()
        ->assertExactJson([
            'message' => 'Two-factor authentication is not enabled.',
            'data' => null,
            'code' => 'TWO_FACTOR_NOT_ENABLED',
        ]);
});

it('returns 422 VALIDATION_ERROR for a code that is not 6 digits', function (string $code): void {
    $response = $this->withToken($this->token)->postJson('/api/v1/admin/auth/two-factor', [
        'code' => $code,
    ]);

    $response->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['code']);
})->with(['12345', '1234567', 'abcdef']);

it('returns 403 FORBIDDEN with an admin token', function (): void {
    $adminToken = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;

    $this->withToken($adminToken)->postJson('/api/v1/admin/auth/two-factor', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
    ])->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
});

it('locks the code step after 5 wrong codes, even with a correct code', function (): void {
    foreach (range(1, 5) as $attempt) {
        $this->withToken($this->token)->postJson('/api/v1/admin/auth/two-factor', [
            'code' => totpCodeForDemoSecret(intdiv(time(), 30) - 20),
        ])->assertJsonPath('code', 'INVALID_TWO_FACTOR_CODE');
    }

    $response = $this->withToken($this->token)->postJson('/api/v1/admin/auth/two-factor', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
    ]);

    $response->assertTooManyRequests()
        ->assertExactJson([
            'message' => 'Too many wrong codes. Try again later.',
            'data' => null,
            'code' => 'TOO_MANY_TWO_FACTOR_ATTEMPTS',
        ]);
    expect(PersonalAccessToken::query()->where('name', 'admin')->count())->toBe(0);
});

it('revokes the limited token when the code step is locked', function (): void {
    foreach (range(1, 5) as $attempt) {
        $this->withToken($this->token)->postJson('/api/v1/admin/auth/two-factor', [
            'code' => totpCodeForDemoSecret(intdiv(time(), 30) - 20),
        ]);
    }

    $this->withToken($this->token)->postJson('/api/v1/admin/auth/two-factor', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
    ])->assertTooManyRequests();

    expect(PersonalAccessToken::query()->where('name', 'two-factor')->count())->toBe(0);

    app('auth')->forgetGuards();
    $this->withToken($this->token)->postJson('/api/v1/admin/auth/two-factor', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
    ])->assertUnauthorized();
});

it('keeps the lock when the admin logs in again within 5 minutes', function (): void {
    foreach (range(1, 5) as $attempt) {
        $this->withToken($this->token)->postJson('/api/v1/admin/auth/two-factor', [
            'code' => totpCodeForDemoSecret(intdiv(time(), 30) - 20),
        ]);
    }

    $this->travel(4)->minutes();

    app('auth')->forgetGuards();
    $newLimitedToken = $this->withToken('')->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ])->assertOk()->json('data.token');

    app('auth')->forgetGuards();
    $this->withToken($newLimitedToken)->postJson('/api/v1/admin/auth/two-factor', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
    ])->assertTooManyRequests()
        ->assertJsonPath('code', 'TOO_MANY_TWO_FACTOR_ATTEMPTS');
});

it('lets the admin in with a correct code after 5 minutes', function (): void {
    foreach (range(1, 5) as $attempt) {
        $this->withToken($this->token)->postJson('/api/v1/admin/auth/two-factor', [
            'code' => totpCodeForDemoSecret(intdiv(time(), 30) - 20),
        ]);
    }

    $this->travel(5)->minutes();
    $this->travel(1)->seconds();

    app('auth')->forgetGuards();
    $newLimitedToken = $this->withToken('')->postJson('/api/v1/admin/auth/login', [
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ])->assertOk()->json('data.token');

    app('auth')->forgetGuards();
    $this->withToken($newLimitedToken)->postJson('/api/v1/admin/auth/two-factor', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
    ])->assertOk()
        ->assertJsonStructure(['message', 'data' => ['token', 'expires_at']]);
});

it('clears the wrong-code count after a correct code', function (): void {
    $limitedToken = $this->token;

    foreach (range(1, 2) as $round) {
        foreach (range(1, 4) as $attempt) {
            app('auth')->forgetGuards();
            $this->withToken($limitedToken)->postJson('/api/v1/admin/auth/two-factor', [
                'code' => totpCodeForDemoSecret(intdiv(time(), 30) - 20),
            ])->assertJsonPath('code', 'INVALID_TWO_FACTOR_CODE');
        }

        app('auth')->forgetGuards();
        $this->withToken($limitedToken)->postJson('/api/v1/admin/auth/two-factor', [
            'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
        ])->assertOk();

        app('auth')->forgetGuards();
        $limitedToken = $this->withToken('')->postJson('/api/v1/admin/auth/login', [
            'email' => 'admin@valorepay.test',
            'password' => 'correct-password',
        ])->assertOk()->json('data.token');
    }
});

it('records a "logged in" audit entry when the admin token is issued', function (): void {
    $before = new DateTimeImmutable;

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->withToken($this->token)
        ->postJson('/api/v1/admin/auth/two-factor', [
            'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
        ])->assertOk();

    $entry = DB::table('audit_system')->sole();

    expect($entry->actor_type)->toBe('admin')
        ->and($entry->actor_id)->toBe($this->admin->id)
        ->and($entry->action)->toBe('logged_in')
        ->and($entry->ip_address)->toBe('203.0.113.7')
        ->and(new DateTimeImmutable($entry->occurred_at))
        ->toBeGreaterThanOrEqual($before->modify('-1 second'))
        ->toBeLessThanOrEqual((new DateTimeImmutable)->modify('+1 second'));
});

it('records no "logged in" entry for a wrong code', function (): void {
    $this->withToken($this->token)->postJson('/api/v1/admin/auth/two-factor', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30) - 20),
    ])->assertUnprocessable();

    expect(DB::table('audit_system')->where('action', 'logged_in')->count())->toBe(0);
});

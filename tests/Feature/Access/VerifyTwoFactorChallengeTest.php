<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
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

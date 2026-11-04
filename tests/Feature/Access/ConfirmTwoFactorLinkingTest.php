<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $this->admin->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;
});

it('links the authenticator with the code from the app and returns an admin token', function (): void {
    $this->admin->update(['pending_two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $response = $this->withToken($this->token)->postJson('/api/v1/admin/two-factor/confirm', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
    ]);

    $response->assertOk()
        ->assertJsonPath('message', 'Two-factor authentication enabled.')
        ->assertJsonStructure(['message', 'data' => ['token', 'expires_at']]);
    expect($this->admin->fresh()->two_factor_secret)->toBe('JBSWY3DPEHPK3PXP')
        ->and($this->admin->fresh()->pending_two_factor_secret)->toBeNull();

    // The guard caches the admin between requests of the same test.
    app('auth')->forgetGuards();
    $this->withToken($response->json('data.token'))->getJson('/api/v1/admin/me')->assertOk();

    app('auth')->forgetGuards();
    $this->withToken($this->token)->postJson('/api/v1/admin/two-factor')->assertUnauthorized();
});

it('returns 422 INVALID_TWO_FACTOR_CODE and keeps two-factor disabled for a wrong code', function (): void {
    $this->admin->update(['pending_two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $response = $this->withToken($this->token)->postJson('/api/v1/admin/two-factor/confirm', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30) - 20),
    ]);

    $response->assertUnprocessable()
        ->assertExactJson([
            'message' => 'Invalid two-factor code.',
            'data' => null,
            'code' => 'INVALID_TWO_FACTOR_CODE',
        ]);
    expect($this->admin->fresh()->two_factor_secret)->toBeNull();
});

it('returns 409 TWO_FACTOR_NOT_STARTED without a started linking', function (): void {
    $response = $this->withToken($this->token)->postJson('/api/v1/admin/two-factor/confirm', [
        'code' => '123456',
    ]);

    $response->assertConflict()
        ->assertExactJson([
            'message' => 'Two-factor linking was not started.',
            'data' => null,
            'code' => 'TWO_FACTOR_NOT_STARTED',
        ]);
});

it('returns 422 VALIDATION_ERROR for a code that is not 6 digits', function (string $code): void {
    $this->admin->update(['pending_two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $response = $this->withToken($this->token)->postJson('/api/v1/admin/two-factor/confirm', [
        'code' => $code,
    ]);

    $response->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['code']);
    expect($this->admin->fresh()->two_factor_secret)->toBeNull();
})->with(['12345', '1234567', 'abcdef']);

it('returns 403 FORBIDDEN with an admin token', function (): void {
    $this->admin->update(['pending_two_factor_secret' => 'JBSWY3DPEHPK3PXP']);
    $adminToken = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;

    $this->withToken($adminToken)->postJson('/api/v1/admin/two-factor/confirm', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
    ])->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    expect($this->admin->fresh()->two_factor_secret)->toBeNull();
});

it('returns six recovery codes in the expected format', function (): void {
    $this->admin->update(['pending_two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $response = $this->withToken($this->token)->postJson('/api/v1/admin/two-factor/confirm', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
    ]);

    $recoveryCodes = $response->assertOk()->json('data.recovery_codes');
    expect($recoveryCodes)->toHaveCount(6)
        ->and(array_unique($recoveryCodes))->toHaveCount(6)
        ->each->toMatch('/^[a-z0-9]{5}-[a-z0-9]{5}$/');
});

it('stores the six recovery codes hashed, never in plain text', function (): void {
    $this->admin->update(['pending_two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $recoveryCodes = $this->withToken($this->token)->postJson('/api/v1/admin/two-factor/confirm', [
        'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
    ])->json('data.recovery_codes');

    $storedHashes = DB::table('admin_recovery_codes')->where('admin_id', $this->admin->id)->pluck('code_hash')->all();
    expect($storedHashes)->toHaveCount(6);
    foreach ($recoveryCodes as $index => $recoveryCode) {
        expect($storedHashes)->not->toContain($recoveryCode)
            ->and(Hash::check($recoveryCode, $storedHashes[$index]))->toBeTrue();
    }
});

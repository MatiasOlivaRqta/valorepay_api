<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
    $this->twoFactorToken = $this->customer->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;
});

it('returns a QR code and leaves the linking pending', function (): void {
    $response = $this->withCredentials()->withUnencryptedCookie('client_token', $this->twoFactorToken)
        ->postJson('/api/v1/client/two-factor');

    $response->assertOk()
        ->assertJsonPath('message', 'Two-factor linking started.')
        ->assertJsonStructure(['message', 'data' => ['qr_code']]);
    expect($response->json('data.qr_code'))->toStartWith('data:image/svg+xml;base64,')
        ->and($this->customer->fresh()->pending_two_factor_secret)->not->toBeNull()
        ->and($this->customer->fresh()->two_factor_secret)->toBeNull();
});

it('returns 409 TWO_FACTOR_ALREADY_ENABLED when already enabled', function (): void {
    $this->customer->update(['two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $response = $this->withCredentials()->withUnencryptedCookie('client_token', $this->twoFactorToken)
        ->postJson('/api/v1/client/two-factor');

    $response->assertConflict()
        ->assertExactJson([
            'message' => 'Two-factor authentication is already enabled.',
            'data' => null,
            'code' => 'TWO_FACTOR_ALREADY_ENABLED',
        ]);
});

it('links the authenticator with a valid code and replaces the cookie with a client token', function (): void {
    $this->customer->update(['pending_two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $response = $this->withCredentials()->withUnencryptedCookie('client_token', $this->twoFactorToken)
        ->postJson('/api/v1/client/two-factor/confirm', [
            'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
        ]);

    $response->assertOk()
        ->assertJsonPath('message', 'Two-factor authentication enabled.');
    expect($this->customer->fresh()->two_factor_secret)->toBe('JBSWY3DPEHPK3PXP')
        ->and($this->customer->fresh()->pending_two_factor_secret)->toBeNull();

    $clientToken = (string) $response->getCookie('client_token', false)?->getValue();
    expect($clientToken)->not->toBe($this->twoFactorToken);

    app('auth')->forgetGuards();
    $this->withCredentials()->withUnencryptedCookie('client_token', $clientToken)->getJson('/api/v1/client/me')->assertOk();

    app('auth')->forgetGuards();
    $this->withCredentials()->withUnencryptedCookie('client_token', $this->twoFactorToken)
        ->postJson('/api/v1/client/two-factor')
        ->assertUnauthorized();
});

it('returns 422 INVALID_TWO_FACTOR_CODE and keeps the authenticator unlinked for a wrong code', function (): void {
    $this->customer->update(['pending_two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $response = $this->withCredentials()->withUnencryptedCookie('client_token', $this->twoFactorToken)
        ->postJson('/api/v1/client/two-factor/confirm', [
            'code' => totpCodeForDemoSecret(intdiv(time(), 30) - 20),
        ]);

    $response->assertUnprocessable()
        ->assertExactJson([
            'message' => 'Invalid two-factor code.',
            'data' => null,
            'code' => 'INVALID_TWO_FACTOR_CODE',
        ]);
    expect($this->customer->fresh()->two_factor_secret)->toBeNull();
});

it('returns 409 TWO_FACTOR_NOT_STARTED without a started linking', function (): void {
    $response = $this->withCredentials()->withUnencryptedCookie('client_token', $this->twoFactorToken)
        ->postJson('/api/v1/client/two-factor/confirm', ['code' => '123456']);

    $response->assertConflict()
        ->assertExactJson([
            'message' => 'Two-factor linking was not started.',
            'data' => null,
            'code' => 'TWO_FACTOR_NOT_STARTED',
        ]);
});

it('returns 6 recovery codes with the xxxxx-xxxxx format when linking', function (): void {
    $this->customer->update(['pending_two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $response = $this->withCredentials()->withUnencryptedCookie('client_token', $this->twoFactorToken)
        ->postJson('/api/v1/client/two-factor/confirm', [
            'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
        ]);

    $codes = $response->assertOk()->json('data.recovery_codes');
    expect($codes)->toHaveCount(6)
        ->and(array_unique($codes))->toHaveCount(6);
    foreach ($codes as $code) {
        expect($code)->toMatch('/^[a-z0-9]{5}-[a-z0-9]{5}$/');
    }
});

it('stores only the hashes of the recovery codes', function (): void {
    $this->customer->update(['pending_two_factor_secret' => 'JBSWY3DPEHPK3PXP']);

    $codes = $this->withCredentials()->withUnencryptedCookie('client_token', $this->twoFactorToken)
        ->postJson('/api/v1/client/two-factor/confirm', [
            'code' => totpCodeForDemoSecret(intdiv(time(), 30)),
        ])->assertOk()->json('data.recovery_codes');

    $storedHashes = DB::table('customer_recovery_codes')
        ->where('customer_id', '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11')
        ->pluck('code_hash')
        ->all();

    expect($storedHashes)->toHaveCount(6);
    foreach ($codes as $code) {
        expect($storedHashes)->not->toContain($code)
            ->and(collect($storedHashes)->contains(fn (string $hash): bool => Hash::check($code, $hash)))->toBeTrue();
    }
});

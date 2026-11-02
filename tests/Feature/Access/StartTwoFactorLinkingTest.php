<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
});

it('returns a QR code for an admin without two-factor', function (): void {
    $token = $this->admin->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;

    $response = $this->withToken($token)->postJson('/api/v1/admin/two-factor');

    $response->assertOk()
        ->assertJsonPath('message', 'Two-factor linking started.')
        ->assertJsonStructure(['message', 'data' => ['qr_code']]);
    expect($response->json('data.qr_code'))->toStartWith('data:image/svg+xml;base64,')
        ->and($this->admin->fresh()->pending_two_factor_secret)->not->toBeNull()
        ->and($this->admin->fresh()->two_factor_secret)->toBeNull();
});

it('returns 409 TWO_FACTOR_ALREADY_ENABLED when already enabled', function (): void {
    $this->admin->update(['two_factor_secret' => 'JBSWY3DPEHPK3PXP']);
    $token = $this->admin->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;

    $response = $this->withToken($token)->postJson('/api/v1/admin/two-factor');

    $response->assertConflict()
        ->assertExactJson([
            'message' => 'Two-factor authentication is already enabled.',
            'data' => null,
            'code' => 'TWO_FACTOR_ALREADY_ENABLED',
        ]);
    expect($this->admin->fresh()->pending_two_factor_secret)->toBeNull();
});

it('returns 403 FORBIDDEN with an admin token', function (): void {
    $token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/admin/two-factor')
        ->assertForbidden()
        ->assertJsonPath('code', 'FORBIDDEN');
    expect($this->admin->fresh()->pending_two_factor_secret)->toBeNull();
});

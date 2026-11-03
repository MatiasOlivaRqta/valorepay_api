<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
});

it('returns 200 "Logged out." with a valid token', function (): void {
    $token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;

    $response = $this->withToken($token)->postJson('/api/v1/admin/auth/logout');

    $response->assertOk()
        ->assertExactJson([
            'message' => 'Logged out.',
            'data' => null,
        ]);
});

it('rejects every token of the admin after logging out', function (): void {
    $currentToken = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    $otherBrowserToken = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;

    $this->withToken($currentToken)->postJson('/api/v1/admin/auth/logout')->assertOk();

    foreach ([$currentToken, $otherBrowserToken] as $token) {
        // The guard caches the admin between requests of the same test.
        app('auth')->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/admin/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }
});

it('keeps the tokens of another admin working', function (): void {
    $otherAdmin = AdminModel::create([
        'name' => 'Other Admin',
        'email' => 'other@valorepay.test',
        'password' => 'other-password',
    ]);
    $otherAdminToken = $otherAdmin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    $token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/admin/auth/logout')->assertOk();
    app('auth')->forgetGuards();

    $this->withToken($otherAdminToken)->getJson('/api/v1/admin/me')
        ->assertOk()
        ->assertJsonPath('data.email', 'other@valorepay.test');
});

it('returns 401 UNAUTHENTICATED without a token', function (): void {
    $response = $this->postJson('/api/v1/admin/auth/logout');

    $response->assertUnauthorized()
        ->assertExactJson([
            'message' => 'Unauthenticated.',
            'data' => null,
            'code' => 'UNAUTHENTICATED',
        ]);
});

it('returns 403 FORBIDDEN and keeps the sessions open for a token without the admin ability', function (): void {
    $limitedToken = $this->admin->createToken('other', ['other'], now()->addHour())->plainTextToken;
    $adminToken = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;

    $this->withToken($limitedToken)->postJson('/api/v1/admin/auth/logout')
        ->assertForbidden()
        ->assertExactJson([
            'message' => 'Forbidden.',
            'data' => null,
            'code' => 'FORBIDDEN',
        ]);
    app('auth')->forgetGuards();

    $this->withToken($adminToken)->getJson('/api/v1/admin/me')->assertOk();
});

it('records a "logged out" audit entry with the admin, date and time, and IP', function (): void {
    $token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    $before = new DateTimeImmutable;

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->withToken($token)
        ->postJson('/api/v1/admin/auth/logout')
        ->assertOk();

    $entry = DB::table('audit_system')->sole();

    expect($entry->actor_type)->toBe('admin')
        ->and($entry->actor_id)->toBe($this->admin->id)
        ->and($entry->action)->toBe('logged_out')
        ->and($entry->ip_address)->toBe('203.0.113.7')
        ->and(new DateTimeImmutable($entry->occurred_at))
        ->toBeGreaterThanOrEqual($before->modify('-1 second'))
        ->toBeLessThanOrEqual((new DateTimeImmutable)->modify('+1 second'));
});

it('records no audit entry when logging out without the admin ability', function (): void {
    $limitedToken = $this->admin->createToken('two-factor', ['two-factor'], now()->addMinutes(10))->plainTextToken;

    $this->withToken($limitedToken)->postJson('/api/v1/admin/auth/logout')->assertForbidden();

    expect(DB::table('audit_system')->count())->toBe(0);
});

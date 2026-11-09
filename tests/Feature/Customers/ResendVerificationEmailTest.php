<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\Fakes\Customers\FakeIdentityVerificationGateway;
use ValorePay\Access\Infrastructure\Persistence\Eloquent\AdminModel;
use ValorePay\Customers\Application\Contracts\IdentityVerificationGatewayInterface;
use ValorePay\Customers\Infrastructure\Mail\VerificationLinkMail;

uses(RefreshDatabase::class);

const PENDING_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';

beforeEach(function (): void {
    $this->admin = AdminModel::create([
        'name' => 'Demo Admin',
        'email' => 'admin@valorepay.test',
        'password' => 'correct-password',
    ]);
    $this->token = $this->admin->createToken('admin', ['admin'], now()->addHour())->plainTextToken;
    $this->gateway = new FakeIdentityVerificationGateway;
    $this->app->instance(IdentityVerificationGatewayInterface::class, $this->gateway);
    Mail::fake();
});

function insertCustomer(array $attributes = []): void
{
    DB::table('customers')->insert([
        'id' => PENDING_CUSTOMER_ID,
        'email' => 'acme@valorepay.test',
        'active' => false,
        'transfer' => false,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Acme',
        ...$attributes,
    ]);
}

function resendUrl(string $customerId = PENDING_CUSTOMER_ID): string
{
    return "/api/v1/admin/customers/{$customerId}/verification-email";
}

it('resends the verification email and records the resend', function (): void {
    insertCustomer();

    $response = $this->withToken($this->token)->postJson(resendUrl());

    $response->assertOk()->assertJsonPath('data.verification_link_sent', true);
    Mail::assertSent(VerificationLinkMail::class, static fn (VerificationLinkMail $mail): bool => $mail->hasTo('acme@valorepay.test')
        && $mail->link === FakeIdentityVerificationGateway::LINK);
    $this->assertDatabaseHas('audit_system', [
        'actor_id' => $this->admin->id,
        'action' => 'verification_email_resent',
    ]);
    expect(DB::table('customers')->value('verification_email_sent_at'))->not->toBeNull();
});

it('rejects resending to a customer that is not pending', function (array $attributes): void {
    insertCustomer($attributes);

    $response = $this->withToken($this->token)->postJson(resendUrl());

    $response->assertConflict()->assertJsonPath('code', 'CUSTOMER_NOT_PENDING');
    Mail::assertNothingSent();
    $this->assertDatabaseMissing('audit_system', ['action' => 'verification_email_resent']);
})->with([
    'active customer' => [['active' => true]],
    'deleted customer' => [['deleted_at' => '2026-11-01 09:00:00']],
]);

it('rejects resending within one minute of the last send and allows it after', function (): void {
    $this->freezeSecond();
    insertCustomer();
    $this->withToken($this->token)->postJson(resendUrl())->assertOk();

    $this->travel(59)->seconds();
    $tooSoon = $this->withToken($this->token)->postJson(resendUrl());

    $this->travel(1)->seconds();
    $afterCooldown = $this->withToken($this->token)->postJson(resendUrl());

    $tooSoon->assertTooManyRequests()->assertJsonPath('code', 'VERIFICATION_EMAIL_COOLDOWN');
    $afterCooldown->assertOk()->assertJsonPath('data.verification_link_sent', true);
    Mail::assertSentCount(2);
});

it('returns 404 when the customer does not exist', function (): void {
    $response = $this->withToken($this->token)->postJson(resendUrl('9d4c1b7e-1a2b-4c3d-8e9f-0a1b2c3d4e5f'));

    $response->assertNotFound()->assertJsonPath('code', 'CUSTOMER_NOT_FOUND');
    Mail::assertNothingSent();
});

it('reports the link as pending, records the failure and allows an immediate retry when Didit fails', function (): void {
    insertCustomer();
    $this->gateway->unavailable = true;

    $failed = $this->withToken($this->token)->postJson(resendUrl());

    $this->gateway->unavailable = false;
    $retry = $this->withToken($this->token)->postJson(resendUrl());

    $failed->assertOk()->assertJsonPath('data.verification_link_sent', false);
    $this->assertDatabaseHas('audit_system', [
        'actor_id' => $this->admin->id,
        'action' => 'verification_email_resend_failed',
    ]);
    $retry->assertOk()->assertJsonPath('data.verification_link_sent', true);
    Mail::assertSentCount(1);
});

it('rejects unauthenticated requests', function (): void {
    insertCustomer();

    $response = $this->postJson(resendUrl());

    $response->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    Mail::assertNothingSent();
});

it('rejects tokens without the admin ability', function (): void {
    insertCustomer();
    $token = $this->admin->createToken('two-factor', ['two-factor'], now()->addHour())->plainTextToken;

    $response = $this->withToken($token)->postJson(resendUrl());

    $response->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    Mail::assertNothingSent();
});

it('keeps a single verification when Didit returns the same session on a resend', function (): void {
    insertCustomer();

    $this->withToken($this->token)->postJson(resendUrl())->assertOk();
    $this->travel(1)->minutes();
    $this->withToken($this->token)->postJson(resendUrl())->assertOk();

    expect(DB::table('kyc_verifs')->where('customer_id', PENDING_CUSTOMER_ID)->count())->toBe(1);
    $this->assertDatabaseHas('kyc_verifs', ['session_id' => FakeIdentityVerificationGateway::SESSION_ID, 'customer_id' => PENDING_CUSTOMER_ID]);
});

it('records the customer as target without values on successful and failed resends', function (): void {
    insertCustomer();
    $this->gateway->unavailable = true;
    $this->withToken($this->token)->postJson(resendUrl())->assertOk();
    $this->gateway->unavailable = false;
    $this->withToken($this->token)->postJson(resendUrl())->assertOk();

    $entries = DB::table('audit_system')
        ->whereIn('action', ['verification_email_resend_failed', 'verification_email_resent'])
        ->get(['target_type', 'target_id', 'old_values', 'new_values']);

    expect($entries)->toHaveCount(2);
    foreach ($entries as $entry) {
        expect($entry->target_type)->toBe('customer')
            ->and($entry->target_id)->toBe(PENDING_CUSTOMER_ID)
            ->and($entry->old_values)->toBeNull()
            ->and($entry->new_values)->toBeNull();
    }
});

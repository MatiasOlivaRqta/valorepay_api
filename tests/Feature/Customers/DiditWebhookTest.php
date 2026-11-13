<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use ValorePay\Customers\Domain\CustomerDocument\Cuit;
use ValorePay\Customers\Infrastructure\Mail\PasswordLinkMail;

uses(RefreshDatabase::class);

const WEBHOOK_SECRET = 'test-webhook-secret';
const WEBHOOK_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';
const WEBHOOK_SESSION_ID = '11111111-2222-4333-8444-555555555555';
const WEBHOOK_VERIFICATION_ID = '7a1b2c3d-4e5f-4a6b-8c7d-9e0f1a2b3c4d';

beforeEach(function (): void {
    config(['identity_verification.didit.webhook_secret' => WEBHOOK_SECRET]);
    DB::table('customers')->insert([
        'id' => WEBHOOK_CUSTOMER_ID,
        'email' => 'acme@valorepay.test',
        'active' => false,
        'transfer' => false,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Acme',
    ]);
    DB::table('kyc_verifs')->insert([
        'id' => WEBHOOK_VERIFICATION_ID,
        'provider' => 'didit',
        'session_id' => WEBHOOK_SESSION_ID,
        'customer_id' => WEBHOOK_CUSTOMER_ID,
        'status' => 'Not Started',
    ]);
});

function webhookPayload(array $overrides = []): array
{
    return [
        'event_id' => '5f0c1a2b-3c4d-4e5f-8a9b-0c1d2e3f4a5b',
        'webhook_type' => 'status.updated',
        'session_id' => WEBHOOK_SESSION_ID,
        'status' => 'Approved',
        'vendor_data' => WEBHOOK_CUSTOMER_ID,
        'timestamp' => now()->getTimestamp(),
        ...$overrides,
    ];
}

function sendWebhook(array $payload, ?string $signature = null, ?int $timestamp = null): TestResponse
{
    $body = json_encode($payload, JSON_THROW_ON_ERROR);
    $headers = [
        'Content-Type' => 'application/json',
        'X-Timestamp' => (string) ($timestamp ?? now()->getTimestamp()),
        'X-Signature' => $signature ?? hash_hmac('sha256', $body, WEBHOOK_SECRET),
    ];

    return test()->call('POST', '/api/v1/webhooks/didit', [], [], [], test()->transformHeadersToServerVars($headers), $body);
}

function customerIsActive(): bool
{
    return (bool) DB::table('customers')->where('id', WEBHOOK_CUSTOMER_ID)->value('active');
}

it('activates the customer and enables its transfers on a signed approved webhook, and stores the event and the decision', function (): void {
    $response = sendWebhook(webhookPayload());

    $response->assertOk()->assertJsonPath('data', null);
    expect(customerIsActive())->toBeTrue()
        ->and((bool) DB::table('customers')->where('id', WEBHOOK_CUSTOMER_ID)->value('transfer'))->toBeTrue();
    $this->assertDatabaseHas('kyc_verifs', ['session_id' => WEBHOOK_SESSION_ID, 'status' => 'Approved']);
    $this->assertDatabaseHas('kyc_webhooks_events', [
        'kyc_verif_id' => WEBHOOK_VERIFICATION_ID,
        'type' => 'status.updated',
        'event_name' => 'kyc.status_changed',
        'event_id' => '5f0c1a2b-3c4d-4e5f-8a9b-0c1d2e3f4a5b',
        'status' => 'Approved',
    ]);
    $this->assertDatabaseHas('audit_system', [
        'actor_type' => 'customer',
        'actor_id' => WEBHOOK_CUSTOMER_ID,
        'action' => 'customer_activated',
    ]);
});

it('stores a declined decision with its code and reason and keeps the customer inactive', function (): void {
    $response = sendWebhook(webhookPayload([
        'status' => 'Declined',
        'decision' => [
            'id_verifications' => [
                ['status' => 'Declined', 'warnings' => [
                    ['risk' => 'DOCUMENT_EXPIRED', 'short_description' => 'The document is expired.'],
                ]],
            ],
        ],
    ]));

    $response->assertOk();
    expect(customerIsActive())->toBeFalse();
    $verification = DB::table('kyc_verifs')->where('session_id', WEBHOOK_SESSION_ID)->first();
    expect($verification->status)->toBe('Declined')
        ->and($verification->decision_code)->toBe('DOCUMENT_EXPIRED')
        ->and($verification->reason)->toBe('The document is expired.')
        ->and($verification->decision_at)->not->toBeNull();
    $this->assertDatabaseMissing('audit_system', ['action' => 'customer_activated']);
});

it('rejects a webhook with an invalid signature, no signature or an expired timestamp', function (?string $signature, ?int $secondsAgo): void {
    $body = json_encode(webhookPayload(), JSON_THROW_ON_ERROR);
    $headers = ['Content-Type' => 'application/json', 'X-Timestamp' => (string) now()->subSeconds($secondsAgo ?? 0)->getTimestamp()];
    if ($signature !== null) {
        $headers['X-Signature'] = $signature === 'valid' ? hash_hmac('sha256', $body, WEBHOOK_SECRET) : $signature;
    }

    $response = $this->call('POST', '/api/v1/webhooks/didit', [], [], [], $this->transformHeadersToServerVars($headers), $body);

    $response->assertUnauthorized()->assertJsonPath('code', 'INVALID_WEBHOOK_SIGNATURE');
    expect(customerIsActive())->toBeFalse()
        ->and(DB::table('kyc_webhooks_events')->count())->toBe(0);
    $this->assertDatabaseHas('kyc_verifs', ['session_id' => WEBHOOK_SESSION_ID, 'status' => 'Not Started']);
})->with([
    'invalid signature' => ['not-a-valid-signature', null],
    'missing signature' => [null, null],
    'expired timestamp' => ['valid', 301],
]);

it('processes the same event only once', function (): void {
    sendWebhook(webhookPayload())->assertOk();
    DB::table('customers')->where('id', WEBHOOK_CUSTOMER_ID)->update(['active' => false]);

    sendWebhook(webhookPayload())->assertOk();

    expect(customerIsActive())->toBeFalse()
        ->and(DB::table('kyc_webhooks_events')->count())->toBe(1)
        ->and(DB::table('audit_system')->where('action', 'customer_activated')->count())->toBe(1);
});

it('answers 200 without changes for an unknown session', function (): void {
    $response = sendWebhook(webhookPayload(['session_id' => '99999999-2222-4333-8444-555555555555']));

    $response->assertOk();
    expect(customerIsActive())->toBeFalse()
        ->and(DB::table('kyc_webhooks_events')->count())->toBe(0);
    $this->assertDatabaseHas('kyc_verifs', ['session_id' => WEBHOOK_SESSION_ID, 'status' => 'Not Started']);
});

it('rejects a signed payload without a valid event id or a session id', function (array $overrides): void {
    $payload = array_filter(webhookPayload($overrides), static fn (mixed $value): bool => $value !== null);

    $response = sendWebhook($payload);

    $response->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_ERROR');
    expect(customerIsActive())->toBeFalse();
})->with([
    'missing event id' => [['event_id' => null]],
    'event id that is not a uuid' => [['event_id' => 'evt-1']],
    'missing session id' => [['session_id' => null]],
    'missing status' => [['status' => null]],
]);

it('emails the password link and stores the token on an approved webhook', function (): void {
    config(['customers.password_link_url' => 'https://client.valorepay.test/password']);
    Mail::fake();

    sendWebhook(webhookPayload())->assertOk();

    $customer = DB::table('customers')->where('id', WEBHOOK_CUSTOMER_ID)->first();
    expect($customer->password_token)->toHaveLength(64)
        ->and($customer->password_token_expires_at)->not->toBeNull();
    Mail::assertSent(PasswordLinkMail::class, static fn (PasswordLinkMail $mail): bool => $mail->hasTo('acme@valorepay.test')
        && str_starts_with($mail->link, 'https://client.valorepay.test/password?token=')
        && hash('sha256', substr($mail->link, strlen('https://client.valorepay.test/password?token='))) === $customer->password_token);
});

it('records the activation with the previous and new active and transfer values', function (): void {
    sendWebhook(webhookPayload())->assertOk();

    $entry = DB::table('audit_system')->where('action', 'customer_activated')->sole();

    expect($entry->target_type)->toBe('customer')
        ->and($entry->target_id)->toBe(WEBHOOK_CUSTOMER_ID)
        ->and(json_decode($entry->old_values, true))->toBe(['active' => false, 'transfer' => false])
        ->and(json_decode($entry->new_values, true))->toBe(['active' => true, 'transfer' => true]);
});

it('marks the customer email as verified on a signed approved webhook', function (): void {
    $this->travelTo(new DateTimeImmutable('2026-11-08 12:00:00'));

    sendWebhook(webhookPayload())->assertOk();

    expect(DB::table('customers')->where('id', WEBHOOK_CUSTOMER_ID)->value('email_verified_at'))->toStartWith('2026-11-08 12:00:00');
});

it('does not mark the email as verified on a declined webhook', function (): void {
    sendWebhook(webhookPayload(['status' => 'Declined']))->assertOk();

    expect(DB::table('customers')->where('id', WEBHOOK_CUSTOMER_ID)->value('email_verified_at'))->toBeNull();
});

it('saves a valid CUIT as TAXID on a signed approved webhook', function (): void {
    sendWebhook(webhookPayload())->assertOk();

    $documents = DB::table('customer_docs')->where('customer_id', WEBHOOK_CUSTOMER_ID)->get();
    expect($documents)->toHaveCount(1)
        ->and($documents[0]->type)->toBe('TAXID')
        ->and($documents[0]->doc)->toMatch('/\A30\d{9}\z/')
        ->and((new Cuit($documents[0]->doc))->value)->toBe($documents[0]->doc);
});

it('keeps the existing TAXID and does not add another on an approved webhook', function (): void {
    DB::table('customer_docs')->insert([
        'id' => '9c1d2e3f-4a5b-4c6d-8e7f-0a1b2c3d4e5f',
        'customer_id' => WEBHOOK_CUSTOMER_ID,
        'type' => 'TAXID',
        'doc' => '30500010912',
    ]);

    sendWebhook(webhookPayload())->assertOk();

    expect(DB::table('customer_docs')->where('customer_id', WEBHOOK_CUSTOMER_ID)->pluck('doc')->all())
        ->toBe(['30500010912']);
});

it('does not create a TAXID on a declined webhook', function (): void {
    sendWebhook(webhookPayload(['status' => 'Declined']))->assertOk();

    $this->assertDatabaseMissing('customer_docs', ['customer_id' => WEBHOOK_CUSTOMER_ID]);
});

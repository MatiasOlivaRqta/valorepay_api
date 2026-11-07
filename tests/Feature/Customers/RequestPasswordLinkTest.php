<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use ValorePay\Customers\Infrastructure\Mail\PasswordLinkMail;

uses(RefreshDatabase::class);

const LINK_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';
const LINK_PREVIOUS_TOKEN = 'previous-password-token';

beforeEach(function (): void {
    config(['customers.password_link_url' => 'https://client.valorepay.test/password']);
    Mail::fake();
    DB::table('customers')->insert([
        'id' => LINK_CUSTOMER_ID,
        'email' => 'acme@valorepay.test',
        'active' => true,
        'transfer' => true,
        'is_pep' => false,
        'type' => 'B',
        'nick' => 'Acme',
        'password_token' => hash('sha256', LINK_PREVIOUS_TOKEN),
        'password_token_expires_at' => now()->subMinute(),
    ]);
});

it('sends a new link and the previous one stops working', function (): void {
    $response = $this->postJson('/api/v1/client/password/link', ['email' => 'acme@valorepay.test']);

    $response->assertAccepted()->assertJsonPath('data', null);
    $sentLink = null;
    Mail::assertSent(PasswordLinkMail::class, function (PasswordLinkMail $mail) use (&$sentLink): bool {
        $sentLink = $mail->link;

        return $mail->hasTo('acme@valorepay.test');
    });
    expect($sentLink)->toStartWith('https://client.valorepay.test/password?token=');
    $newToken = substr((string) $sentLink, strlen('https://client.valorepay.test/password?token='));

    $this->postJson('/api/v1/client/password', ['token' => LINK_PREVIOUS_TOKEN, 'password' => 'abcdef12'])
        ->assertUnprocessable()->assertJsonPath('code', 'INVALID_PASSWORD_TOKEN');
    $this->postJson('/api/v1/client/password', ['token' => $newToken, 'password' => 'abcdef12'])->assertOk();
});

it('answers 202 without an email for an unknown email', function (): void {
    $known = $this->postJson('/api/v1/client/password/link', ['email' => 'acme@valorepay.test']);
    Mail::fake();

    $unknown = $this->postJson('/api/v1/client/password/link', ['email' => 'nobody@valorepay.test']);

    $unknown->assertAccepted();
    expect($unknown->json())->toBe($known->json());
    Mail::assertNothingSent();
});

it('answers 429 over the rate limit', function (): void {
    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/client/password/link', ['email' => 'acme@valorepay.test'])->assertAccepted();
    }

    $response = $this->postJson('/api/v1/client/password/link', ['email' => 'acme@valorepay.test']);

    $response->assertTooManyRequests()->assertJsonPath('code', 'TOO_MANY_REQUESTS');
});

it('finds the customer whatever the case of the email', function (): void {
    $this->postJson('/api/v1/client/password/link', ['email' => 'ACME@ValorePay.test'])->assertAccepted();

    Mail::assertSent(PasswordLinkMail::class, static fn (PasswordLinkMail $mail): bool => $mail->hasTo('acme@valorepay.test'));
});

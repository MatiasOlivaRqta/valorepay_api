<?php

declare(strict_types=1);

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Fakes\Customers\FakeIdentityVerificationGateway;
use Tests\TestCase;
use ValorePay\Customers\Application\Exceptions\IdentityVerificationUnavailableException;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Infrastructure\IdentityVerification\Didit\DiditGateway;

uses(TestCase::class);

const DIDIT_SESSION_URL = 'https://verify.didit.me/session/abc';
const DIDIT_SESSION_ID = '11111111-2222-4333-8444-555555555555';

beforeEach(function (): void {
    config([
        'identity_verification.didit.base_url' => 'https://didit.test',
        'identity_verification.didit.api_key' => 'test-api-key',
        'identity_verification.didit.kyc_workflow_id' => 'kyc-workflow',
        'identity_verification.didit.kyb_workflow_id' => 'kyb-workflow',
    ]);

    Http::preventStrayRequests();
    Http::fake(['didit.test/v3/session/' => Http::response(['session_id' => DIDIT_SESSION_ID, 'url' => DIDIT_SESSION_URL], 201)]);
});

dataset('gateways', [
    'fake' => [fn () => new FakeIdentityVerificationGateway, FakeIdentityVerificationGateway::SESSION_ID, FakeIdentityVerificationGateway::LINK],
    'didit' => [fn () => app(DiditGateway::class), DIDIT_SESSION_ID, DIDIT_SESSION_URL],
]);

it('returns the verification session with its id and link', function (Closure $gateway, string $expectedSessionId, string $expectedLink): void {
    $session = $gateway()->createSession(new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'), CustomerType::Client);

    expect($session->sessionId)->toBe($expectedSessionId)
        ->and($session->url)->toBe($expectedLink);
})->with('gateways');

it('uses the workflow of the customer type', function (CustomerType $type, string $expectedWorkflow): void {
    app(DiditGateway::class)->createSession(new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'), $type);

    Http::assertSent(static fn (Request $request): bool => $request['workflow_id'] === $expectedWorkflow
        && $request['vendor_data'] === '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'
        && $request->hasHeader('x-api-key', 'test-api-key'));
})->with([
    'type C uses KYC' => [CustomerType::Client, 'kyc-workflow'],
    'type B uses KYB' => [CustomerType::Business, 'kyb-workflow'],
]);

dataset('didit failures', [
    'connection failure' => [static fn () => throw new ConnectionException('timed out')],
    'server error' => [static fn () => Http::response(['detail' => 'error'], 500)],
    'rejected request' => [static fn () => Http::response(['detail' => 'error'], 400)],
    'success without link' => [static fn () => Http::response(['session_id' => DIDIT_SESSION_ID], 201)],
    'success without session id' => [static fn () => Http::response(['url' => DIDIT_SESSION_URL], 201)],
    'success with invalid body' => [static fn () => Http::response('<html>', 200)],
]);

it('raises the exception and logs the failure when Didit fails', function (Closure $response): void {
    Log::spy();
    config(['identity_verification.didit.base_url' => 'https://didit-failing.test']);
    Http::fake(['didit-failing.test/v3/session/' => $response]);

    try {
        app(DiditGateway::class)->createSession(new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'), CustomerType::Client);
        $this->fail('The gateway did not raise the exception.');
    } catch (IdentityVerificationUnavailableException) {
        Log::shouldHaveReceived('error')->once();
    }
})->with('didit failures');

it('raises the exception without calling Didit when the configuration is missing', function (string $key): void {
    config(["identity_verification.didit.{$key}" => null]);

    app(DiditGateway::class)->createSession(new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'), CustomerType::Client);
})->with(['api_key', 'kyc_workflow_id'])->throws(IdentityVerificationUnavailableException::class);

<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::get('/test/client-ip', fn (Request $request): string => (string) $request->ip());
});

it('uses the forwarded IP when the request carries the correct proxy secret', function (): void {
    config(['trustedproxy.secret' => 'front-admin-secret']);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10'])
        ->withHeader('X-Forwarded-For', '203.0.113.7')
        ->withHeader('X-Proxy-Secret', 'front-admin-secret')
        ->get('/test/client-ip');

    $response->assertOk()->assertContent('203.0.113.7');
});

it('ignores X-Forwarded-For when the proxy secret is wrong', function (): void {
    config(['trustedproxy.secret' => 'front-admin-secret']);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->withHeader('X-Forwarded-For', '203.0.113.7')
        ->withHeader('X-Proxy-Secret', 'guessed-secret')
        ->get('/test/client-ip');

    $response->assertOk()->assertContent('198.51.100.20');
});

it('ignores X-Forwarded-For when the proxy secret header is missing', function (): void {
    config(['trustedproxy.secret' => 'front-admin-secret']);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->withHeader('X-Forwarded-For', '203.0.113.7')
        ->get('/test/client-ip');

    $response->assertOk()->assertContent('198.51.100.20');
});

it('ignores X-Forwarded-For when no proxy secret is configured, even if the request sends an empty secret', function (): void {
    config(['trustedproxy.secret' => '']);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->withHeader('X-Forwarded-For', '203.0.113.7')
        ->withHeader('X-Proxy-Secret', '')
        ->get('/test/client-ip');

    $response->assertOk()->assertContent('198.51.100.20');
});

it('ignores X-Forwarded-For for a Forge host without the secret', function (): void {
    config(['trustedproxy.secret' => 'front-admin-secret']);

    // Laravel's default TrustProxies trusts every caller whose Host ends in .on-forge.com or .on-vapor.com.
    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->withHeader('X-Forwarded-For', '203.0.113.7')
        ->get('http://x.on-forge.com/test/client-ip');

    $response->assertOk()->assertContent('198.51.100.20');
});

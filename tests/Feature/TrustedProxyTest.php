<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    $this->originalTrustedProxies = $_SERVER['TRUSTED_PROXIES'] ?? null;
});

afterEach(function (): void {
    if ($this->originalTrustedProxies === null) {
        unset($_SERVER['TRUSTED_PROXIES']);

        return;
    }

    $_SERVER['TRUSTED_PROXIES'] = $this->originalTrustedProxies;
});

function registerClientIpRoute(): void
{
    Route::get('/test/client-ip', fn (Request $request): string => (string) $request->ip());
}

it('uses the forwarded IP when the request comes from the address in TRUSTED_PROXIES', function (): void {
    $_SERVER['TRUSTED_PROXIES'] = '10.0.0.10';
    config(['trustedproxy' => require config_path('trustedproxy.php')]);
    registerClientIpRoute();

    $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10'])
        ->withHeader('X-Forwarded-For', '203.0.113.7')
        ->get('/test/client-ip');

    $response->assertOk()->assertContent('203.0.113.7');
});

it('ignores a forged X-Forwarded-For from an untrusted address', function (): void {
    config(['trustedproxy.proxies' => '10.0.0.10']);
    registerClientIpRoute();

    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->withHeader('X-Forwarded-For', '203.0.113.7')
        ->get('/test/client-ip');

    $response->assertOk()->assertContent('198.51.100.20');
});

it('ignores X-Forwarded-For when no trusted address is configured', function (): void {
    config(['trustedproxy.proxies' => null]);
    registerClientIpRoute();

    $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10'])
        ->withHeader('X-Forwarded-For', '203.0.113.7')
        ->get('/test/client-ip');

    $response->assertOk()->assertContent('10.0.0.10');
});

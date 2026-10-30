<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    $this->originalTrustedProxies = [
        'server' => $_SERVER['TRUSTED_PROXIES'] ?? null,
        'env' => $_ENV['TRUSTED_PROXIES'] ?? null,
        'putenv' => getenv('TRUSTED_PROXIES'),
    ];

    Route::get('/test/client-ip', fn (Request $request): string => (string) $request->ip());
});

afterEach(function (): void {
    ['server' => $server, 'env' => $env, 'putenv' => $putenv] = $this->originalTrustedProxies;

    unset($_SERVER['TRUSTED_PROXIES'], $_ENV['TRUSTED_PROXIES']);
    putenv('TRUSTED_PROXIES');

    if ($server !== null) {
        $_SERVER['TRUSTED_PROXIES'] = $server;
    }

    if ($env !== null) {
        $_ENV['TRUSTED_PROXIES'] = $env;
    }

    if ($putenv !== false) {
        putenv('TRUSTED_PROXIES='.$putenv);
    }
});

it('uses the forwarded IP when the request comes from the address in TRUSTED_PROXIES', function (): void {
    $_SERVER['TRUSTED_PROXIES'] = '10.0.0.10';
    config(['trustedproxy' => require config_path('trustedproxy.php')]);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10'])
        ->withHeader('X-Forwarded-For', '203.0.113.7')
        ->get('/test/client-ip');

    $response->assertOk()->assertContent('203.0.113.7');
});

it('ignores a forged X-Forwarded-For from an untrusted address', function (): void {
    config(['trustedproxy.proxies' => '10.0.0.10']);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->withHeader('X-Forwarded-For', '203.0.113.7')
        ->get('/test/client-ip');

    $response->assertOk()->assertContent('198.51.100.20');
});

it('ignores X-Forwarded-For when no trusted address is configured', function (): void {
    config(['trustedproxy.proxies' => null]);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.10'])
        ->withHeader('X-Forwarded-For', '203.0.113.7')
        ->get('/test/client-ip');

    $response->assertOk()->assertContent('10.0.0.10');
});

it('ignores X-Forwarded-For when TRUSTED_PROXIES is not set, even for a Forge host', function (): void {
    unset($_SERVER['TRUSTED_PROXIES'], $_ENV['TRUSTED_PROXIES']);
    putenv('TRUSTED_PROXIES');
    config(['trustedproxy' => require config_path('trustedproxy.php')]);

    // With a null config, Laravel trusts every caller whose Host ends in .on-forge.com or .on-vapor.com.
    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.20'])
        ->withHeader('X-Forwarded-For', '203.0.113.7')
        ->get('http://x.on-forge.com/test/client-ip');

    $response->assertOk()->assertContent('198.51.100.20');
});

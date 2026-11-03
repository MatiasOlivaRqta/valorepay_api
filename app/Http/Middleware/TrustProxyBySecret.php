<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class TrustProxyBySecret
{
    private const HEADER = 'X-Proxy-Secret';

    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('trustedproxy.secret');

        if (is_string($secret) && $secret !== '' && hash_equals($secret, (string) $request->header(self::HEADER))) {
            Request::setTrustedProxies([$request->server->get('REMOTE_ADDR')], Request::HEADER_X_FORWARDED_FOR);
        } else {
            Request::setTrustedProxies([], Request::HEADER_X_FORWARDED_FOR);
        }

        return $next($request);
    }
}

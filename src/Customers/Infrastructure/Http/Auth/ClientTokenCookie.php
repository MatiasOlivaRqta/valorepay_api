<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Auth;

use Symfony\Component\HttpFoundation\Cookie;

final class ClientTokenCookie
{
    public static function forget(): Cookie
    {
        return self::create('', 0)->withExpires(now()->subYear());
    }

    public static function create(string $token, int $lifetimeMinutes): Cookie
    {
        return Cookie::create('client_token')
            ->withValue($token)
            ->withExpires(now()->addMinutes($lifetimeMinutes))
            ->withSecure(true)
            ->withHttpOnly(true)
            ->withSameSite(Cookie::SAMESITE_STRICT);
    }
}

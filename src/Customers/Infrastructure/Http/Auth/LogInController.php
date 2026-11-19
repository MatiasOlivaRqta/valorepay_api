<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Auth;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Cookie;
use ValorePay\Customers\Application\LogIn\LogInCommand;
use ValorePay\Customers\Application\LogIn\ThrottledLogInHandler;

final class LogInController
{
    private const COOKIE_LIFETIME_MINUTES = 10;

    public function __construct(private readonly ThrottledLogInHandler $handler) {}

    public function __invoke(LogInRequest $request): JsonResponse
    {
        $result = $this->handler->handle(new LogInCommand(
            (string) $request->validated('email'),
            (string) $request->validated('password'),
            (string) $request->ip(),
        ));

        return ApiResponse::success('Two-factor authentication required.', new LogInResource($result))
            ->withCookie(Cookie::create('client_token')
                ->withValue($result->token)
                ->withExpires(now()->addMinutes(self::COOKIE_LIFETIME_MINUTES))
                ->withSecure(true)
                ->withHttpOnly(true)
                ->withSameSite(Cookie::SAMESITE_STRICT));
    }
}

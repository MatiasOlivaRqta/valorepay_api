<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\TwoFactor;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Cookie;
use ValorePay\Customers\Application\ConfirmTwoFactorLinking\ConfirmTwoFactorLinkingCommand;
use ValorePay\Customers\Application\ConfirmTwoFactorLinking\ConfirmTwoFactorLinkingHandler;

final class ConfirmTwoFactorLinkingController
{
    private const COOKIE_LIFETIME_MINUTES = 60;

    public function __construct(private readonly ConfirmTwoFactorLinkingHandler $handler) {}

    public function __invoke(ConfirmTwoFactorLinkingRequest $request): JsonResponse
    {
        $authenticatedCustomer = $request->user('client') ?? throw new AuthenticationException;
        $token = $this->handler->handle(new ConfirmTwoFactorLinkingCommand(
            (string) $authenticatedCustomer->getAuthIdentifier(),
            (string) $request->validated('code'),
        ));

        return ApiResponse::success('Two-factor authentication enabled.', null)
            ->withCookie(Cookie::create('client_token')
                ->withValue($token)
                ->withExpires(now()->addMinutes(self::COOKIE_LIFETIME_MINUTES))
                ->withSecure(true)
                ->withHttpOnly(true)
                ->withSameSite(Cookie::SAMESITE_STRICT));
    }
}

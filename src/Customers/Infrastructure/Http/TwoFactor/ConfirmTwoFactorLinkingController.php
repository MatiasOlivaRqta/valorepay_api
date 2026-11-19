<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\TwoFactor;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Customers\Application\ConfirmTwoFactorLinking\ConfirmTwoFactorLinkingCommand;
use ValorePay\Customers\Application\ConfirmTwoFactorLinking\ConfirmTwoFactorLinkingHandler;
use ValorePay\Customers\Infrastructure\Http\Auth\ClientTokenCookie;

final class ConfirmTwoFactorLinkingController
{
    private const COOKIE_LIFETIME_MINUTES = 60;

    public function __construct(private readonly ConfirmTwoFactorLinkingHandler $handler) {}

    public function __invoke(ConfirmTwoFactorLinkingRequest $request): JsonResponse
    {
        $authenticatedCustomer = $request->user('client') ?? throw new AuthenticationException;
        $linked = $this->handler->handle(new ConfirmTwoFactorLinkingCommand(
            (string) $authenticatedCustomer->getAuthIdentifier(),
            (string) $request->validated('code'),
        ));

        return ApiResponse::success('Two-factor authentication enabled.', new TwoFactorLinkedResource($linked))
            ->withCookie(ClientTokenCookie::create($linked->token, self::COOKIE_LIFETIME_MINUTES));
    }
}

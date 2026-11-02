<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http\TwoFactor;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Access\Application\TwoFactor\ConfirmTwoFactorLinking\ConfirmTwoFactorLinkingCommand;
use ValorePay\Access\Application\TwoFactor\ConfirmTwoFactorLinking\ConfirmTwoFactorLinkingHandler;
use ValorePay\Access\Infrastructure\Http\Auth\AccessTokenResource;

final class ConfirmTwoFactorLinkingController
{
    public function __construct(private readonly ConfirmTwoFactorLinkingHandler $handler) {}

    public function __invoke(ConfirmTwoFactorLinkingRequest $request): JsonResponse
    {
        $authenticatedAdmin = $request->user('admin') ?? throw new AuthenticationException;

        $token = $this->handler->handle(new ConfirmTwoFactorLinkingCommand(
            (string) $authenticatedAdmin->getAuthIdentifier(),
            (string) $request->validated('code'),
        ));

        return ApiResponse::success('Two-factor authentication enabled.', new AccessTokenResource($token));
    }
}

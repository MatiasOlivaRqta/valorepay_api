<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http\TwoFactor;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ValorePay\Access\Application\TwoFactor\StartTwoFactorLinking\StartTwoFactorLinkingCommand;
use ValorePay\Access\Application\TwoFactor\StartTwoFactorLinking\StartTwoFactorLinkingHandler;

final class StartTwoFactorLinkingController
{
    public function __construct(private readonly StartTwoFactorLinkingHandler $handler) {}

    public function __invoke(Request $request): JsonResponse
    {
        $authenticatedAdmin = $request->user('admin') ?? throw new AuthenticationException;

        $qrCode = $this->handler->handle(new StartTwoFactorLinkingCommand(
            (string) $authenticatedAdmin->getAuthIdentifier(),
        ));

        return ApiResponse::success('Two-factor linking started.', new TwoFactorQrCodeResource($qrCode));
    }
}

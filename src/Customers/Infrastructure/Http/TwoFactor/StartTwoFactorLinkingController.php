<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\TwoFactor;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ValorePay\Customers\Application\StartTwoFactorLinking\StartTwoFactorLinkingCommand;
use ValorePay\Customers\Application\StartTwoFactorLinking\StartTwoFactorLinkingHandler;

final class StartTwoFactorLinkingController
{
    public function __construct(private readonly StartTwoFactorLinkingHandler $handler) {}

    public function __invoke(Request $request): JsonResponse
    {
        $authenticatedCustomer = $request->user('client') ?? throw new AuthenticationException;
        $qrCode = $this->handler->handle(new StartTwoFactorLinkingCommand(
            (string) $authenticatedCustomer->getAuthIdentifier(),
        ));

        return ApiResponse::success('Two-factor linking started.', new TwoFactorQrCodeResource($qrCode));
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\TwoFactor;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Customers\Application\VerifyTwoFactorChallenge\ThrottledVerifyTwoFactorChallengeHandler;
use ValorePay\Customers\Application\VerifyTwoFactorChallenge\VerifyTwoFactorChallengeCommand;
use ValorePay\Customers\Infrastructure\Http\Auth\ClientTokenCookie;

final class VerifyTwoFactorChallengeController
{
    private const COOKIE_LIFETIME_MINUTES = 60;

    public function __construct(private readonly ThrottledVerifyTwoFactorChallengeHandler $handler) {}

    public function __invoke(VerifyTwoFactorChallengeRequest $request): JsonResponse
    {
        $authenticatedCustomer = $request->user('client') ?? throw new AuthenticationException;
        $token = $this->handler->handle(new VerifyTwoFactorChallengeCommand(
            (string) $authenticatedCustomer->getAuthIdentifier(),
            (string) $request->validated('code'),
            (string) $request->ip(),
        ));

        return ApiResponse::success('Logged in.', null)
            ->withCookie(ClientTokenCookie::create($token, self::COOKIE_LIFETIME_MINUTES));
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http\TwoFactor;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\ThrottledVerifyTwoFactorChallengeHandler;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\VerifyTwoFactorChallengeCommand;
use ValorePay\Access\Infrastructure\Http\Auth\AccessTokenResource;

final class VerifyTwoFactorChallengeController
{
    public function __construct(private readonly ThrottledVerifyTwoFactorChallengeHandler $handler) {}

    public function __invoke(VerifyTwoFactorChallengeRequest $request): JsonResponse
    {
        $authenticatedAdmin = $request->user('admin') ?? throw new AuthenticationException;

        $token = $this->handler->handle(new VerifyTwoFactorChallengeCommand(
            (string) $authenticatedAdmin->getAuthIdentifier(),
            (string) $request->validated('code'),
            (string) $request->ip(),
        ));

        return ApiResponse::success('Logged in.', new AccessTokenResource($token));
    }
}

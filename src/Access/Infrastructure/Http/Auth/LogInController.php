<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http\Auth;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use ValorePay\Access\Application\Auth\LogIn\LogInCommand;
use ValorePay\Access\Application\Auth\LogIn\ThrottledLogInHandler;

final class LogInController
{
    public function __construct(private readonly ThrottledLogInHandler $handler) {}

    public function __invoke(LogInRequest $request): JsonResponse
    {
        $result = $this->handler->handle(new LogInCommand(
            (string) $request->validated('email'),
            (string) $request->validated('password'),
            (string) $request->ip(),
        ));

        return ApiResponse::success('Two-factor authentication required.', new LogInResource($result));
    }
}

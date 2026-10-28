<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use ValorePay\Access\Application\LogIn\LogInCommand;
use ValorePay\Access\Application\LogIn\LogInHandler;

final class LogInController
{
    public function __construct(private readonly LogInHandler $handler) {}

    public function __invoke(LogInRequest $request): JsonResponse
    {
        $token = $this->handler->handle(new LogInCommand(
            (string) $request->validated('email'),
            (string) $request->validated('password'),
        ));

        return ApiResponse::success('Logged in.', new AccessTokenResource($token));
    }
}

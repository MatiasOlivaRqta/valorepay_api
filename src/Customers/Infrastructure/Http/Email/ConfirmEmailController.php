<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Email;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use ValorePay\Customers\Application\ConfirmEmail\ConfirmEmailCommand;
use ValorePay\Customers\Application\ConfirmEmail\ConfirmEmailHandler;

final class ConfirmEmailController
{
    public function __construct(private readonly ConfirmEmailHandler $handler) {}

    public function __invoke(ConfirmEmailRequest $request): JsonResponse
    {
        $this->handler->handle(new ConfirmEmailCommand(
            (string) $request->validated('token'),
            $request->ip() ?? '',
            now()->toDateTimeImmutable(),
        ));

        return ApiResponse::success('Email confirmed.', null);
    }
}

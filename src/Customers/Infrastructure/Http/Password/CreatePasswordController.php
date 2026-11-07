<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Password;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use ValorePay\Customers\Application\CreatePassword\CreatePasswordCommand;
use ValorePay\Customers\Application\CreatePassword\CreatePasswordHandler;
use ValorePay\Customers\Application\CreatePassword\InvalidPasswordTokenException;

final class CreatePasswordController
{
    public function __construct(private readonly CreatePasswordHandler $handler) {}

    /**
     * @throws InvalidPasswordTokenException
     * @throws ValidationException
     */
    public function __invoke(CreatePasswordRequest $request): JsonResponse
    {
        $this->handler->handle(new CreatePasswordCommand(
            (string) $request->validated('token'),
            (string) $request->validated('password'),
            now()->toDateTimeImmutable(),
        ));

        return ApiResponse::success('Password created.', null);
    }
}

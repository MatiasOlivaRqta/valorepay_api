<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Http\Fees;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\TooManyTwoFactorAttemptsException;
use ValorePay\Fees\Application\DeactivateFee\DeactivateFeeCommand;
use ValorePay\Fees\Application\DeactivateFee\DeactivateFeeHandler;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyInactiveException;

final class DeactivateFeeController
{
    public function __construct(private readonly DeactivateFeeHandler $handler) {}

    /**
     * @throws FeeNotFoundException
     * @throws FeeAlreadyInactiveException
     * @throws InvalidTwoFactorCodeException
     * @throws TooManyTwoFactorAttemptsException
     */
    public function __invoke(DeactivateFeeRequest $request, string $id): JsonResponse
    {
        $admin = $request->user('admin') ?? throw new AuthenticationException;
        $fee = $this->handler->handle(new DeactivateFeeCommand(
            (string) $admin->getAuthIdentifier(),
            (string) $request->ip(),
            $id,
            $request->validated('code'),
        ));

        return ApiResponse::success('Fee deactivated.', new FeeResource($fee));
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Http\Fees;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\TooManyTwoFactorAttemptsException;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Application\UpdateFee\UpdateFeeCommand;
use ValorePay\Fees\Application\UpdateFee\UpdateFeeHandler;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeNotActiveException;
use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FixedFee;

final class UpdateFeeController
{
    public function __construct(private readonly UpdateFeeHandler $handler) {}

    /**
     * @throws FeeNotFoundException
     * @throws FeeNotActiveException
     * @throws InvalidTwoFactorCodeException
     * @throws TooManyTwoFactorAttemptsException
     */
    public function __invoke(UpdateFeeRequest $request, string $id): JsonResponse
    {
        $admin = $request->user('admin') ?? throw new AuthenticationException;
        $fee = $this->handler->handle(new UpdateFeeCommand(
            (string) $admin->getAuthIdentifier(),
            (string) $request->ip(),
            $id,
            new FeePercentage((int) $request->validated('fee_percentage')),
            new FixedFee((int) $request->validated('fee_fix')),
            $request->validated('code'),
        ));

        return ApiResponse::success('Fee updated.', new FeeResource($fee));
    }
}

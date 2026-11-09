<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Http\Fees;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ValorePay\Fees\Application\Exceptions\ActiveFeeAlreadyExistsException;
use ValorePay\Fees\Application\Exceptions\CustomerNotEligibleException;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Application\ReactivateFee\ReactivateFeeCommand;
use ValorePay\Fees\Application\ReactivateFee\ReactivateFeeHandler;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyActiveException;

final class ReactivateFeeController
{
    public function __construct(private readonly ReactivateFeeHandler $handler) {}

    /**
     * @throws FeeNotFoundException
     * @throws FeeAlreadyActiveException
     * @throws CustomerNotEligibleException
     * @throws ActiveFeeAlreadyExistsException
     */
    public function __invoke(Request $request, string $id): JsonResponse
    {
        $admin = $request->user('admin') ?? throw new AuthenticationException;
        $fee = $this->handler->handle(new ReactivateFeeCommand(
            (string) $admin->getAuthIdentifier(),
            (string) $request->ip(),
            $id,
        ));

        return ApiResponse::success('Fee reactivated.', new FeeResource($fee));
    }
}

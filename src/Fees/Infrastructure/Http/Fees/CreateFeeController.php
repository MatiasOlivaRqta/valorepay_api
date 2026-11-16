<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Http\Fees;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Fees\Application\CreateFee\CreateFeeCommand;
use ValorePay\Fees\Application\CreateFee\CreateFeeHandler;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FeeTerms;
use ValorePay\Fees\Domain\Fee\FeeType;
use ValorePay\Fees\Domain\Fee\FixedFee;

final class CreateFeeController
{
    public function __construct(private readonly CreateFeeHandler $handler) {}

    public function __invoke(CreateFeeRequest $request): JsonResponse
    {
        $authenticatedAdmin = $request->user('admin') ?? throw new AuthenticationException;
        $terms = new FeeTerms(
            FeeType::from($request->validated('type')),
            FeeMethod::from($request->validated('method')),
            new FeePercentage((int) $request->validated('fee_percentage')),
            new FixedFee((int) $request->validated('fee_fix')),
        );
        $fee = $this->handler->handle(new CreateFeeCommand(
            (string) $authenticatedAdmin->getAuthIdentifier(),
            (string) $request->ip(),
            $terms,
            $request->validated('customer_id'),
            $request->validated('cvu_id'),
        ));

        return ApiResponse::success('Fee created.', new FeeResource($fee), 201);
    }
}

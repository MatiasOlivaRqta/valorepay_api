<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Http\Fees;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Application\GetFee\GetFeeCommand;
use ValorePay\Fees\Application\GetFee\GetFeeHandler;

final class ShowFeeController
{
    public function __construct(private readonly GetFeeHandler $handler) {}

    /** @throws FeeNotFoundException */
    public function __invoke(string $id): JsonResponse
    {
        $item = $this->handler->handle(new GetFeeCommand($id));

        return ApiResponse::success('Fee.', new FeeResource($item->fee, $item->customerEmail, $item->cvu));
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Http\Fees;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use ValorePay\Fees\Application\ListFees\ListFeesCommand;
use ValorePay\Fees\Application\ListFees\ListFeesHandler;
use ValorePay\Fees\Domain\Fee\FeeFilters;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeeType;

final class ListFeesController
{
    public function __construct(private readonly ListFeesHandler $handler) {}

    public function __invoke(ListFeesRequest $request): JsonResponse
    {
        $page = $this->handler->handle(new ListFeesCommand(
            $request->integer('page', 1),
            $request->integer('per_page', 20),
            new FeeFilters(
                $request->validated('customer_id'),
                $request->enum('type', FeeType::class),
                $request->enum('method', FeeMethod::class),
                $request->has('active') ? $request->boolean('active') : null,
            ),
        ));

        return ApiResponse::paginated('Fees.', FeeListResource::collection($page->items), [
            'current_page' => $page->page,
            'per_page' => $page->perPage,
            'total' => $page->total,
            'last_page' => $page->lastPage,
        ]);
    }
}

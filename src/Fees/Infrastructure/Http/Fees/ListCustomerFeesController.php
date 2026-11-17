<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Http\Fees;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use ValorePay\Fees\Application\ListCustomerFees\ListCustomerFeesCommand;
use ValorePay\Fees\Application\ListCustomerFees\ListCustomerFeesHandler;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeeType;

final class ListCustomerFeesController
{
    public function __construct(private readonly ListCustomerFeesHandler $handler) {}

    public function __invoke(ListCustomerFeesRequest $request, string $customer): JsonResponse
    {
        $page = $this->handler->handle(new ListCustomerFeesCommand(
            $customer,
            $request->integer('page', 1),
            $request->integer('per_page', 20),
            $request->enum('type', FeeType::class),
            $request->enum('method', FeeMethod::class),
            $request->has('active') ? $request->boolean('active') : null,
            $request->validated('cvu_id'),
        ));

        return ApiResponse::paginated('Fees.', FeeListResource::collection($page->items), [
            'current_page' => $page->page,
            'per_page' => $page->perPage,
            'total' => $page->total,
            'last_page' => $page->lastPage,
        ]);
    }
}

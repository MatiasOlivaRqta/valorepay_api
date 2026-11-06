<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use ValorePay\Customers\Application\ListCustomers\ListCustomersCommand;
use ValorePay\Customers\Application\ListCustomers\ListCustomersHandler;
use ValorePay\Customers\Domain\Customer\CustomerDeletedFilter;
use ValorePay\Customers\Domain\Customer\CustomerFilters;

final class ListCustomersController
{
    public function __construct(private readonly ListCustomersHandler $handler) {}

    public function __invoke(ListCustomersRequest $request): JsonResponse
    {
        $page = $this->handler->handle(new ListCustomersCommand(
            $request->integer('page', 1),
            $request->integer('per_page', 20),
            new CustomerFilters(
                $request->validated('search'),
                $request->enum('deleted', CustomerDeletedFilter::class) ?? CustomerDeletedFilter::Without,
                $request->has('transfer') ? $request->boolean('transfer') : null,
                $request->has('active') ? $request->boolean('active') : null,
            ),
        ));

        return ApiResponse::paginated('Customers.', CustomerResource::collection($page->customers), [
            'current_page' => $page->page,
            'per_page' => $page->perPage,
            'total' => $page->total,
            'last_page' => $page->lastPage,
        ]);
    }
}

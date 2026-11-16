<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use ValorePay\Customers\Application\ListCustomers\ListCustomersCommand;
use ValorePay\Customers\Application\ListCustomers\ListCustomersHandler;
use ValorePay\Customers\Domain\Customer\Customer;
use ValorePay\Customers\Domain\Customer\CustomerDeletedFilter;
use ValorePay\Customers\Domain\Customer\CustomerFilters;

final class ListCustomersController
{
    public function __construct(private readonly ListCustomersHandler $handler) {}

    public function __invoke(ListCustomersRequest $request): JsonResponse
    {
        $list = $this->handler->handle(new ListCustomersCommand(
            $request->integer('page', 1),
            $request->integer('per_page', 20),
            new CustomerFilters(
                $request->validated('search'),
                $request->enum('deleted', CustomerDeletedFilter::class) ?? CustomerDeletedFilter::Without,
                $request->has('transfer') ? $request->boolean('transfer') : null,
                $request->has('active') ? $request->boolean('active') : null,
            ),
        ));

        $page = $list->page;
        $resources = array_map(
            static fn (Customer $customer): CustomerListResource => new CustomerListResource(
                $customer,
                in_array($customer->id()->value, $list->failedCvuCustomerIds, true),
            ),
            $page->customers,
        );

        return ApiResponse::paginated('Customers.', CustomerListResource::collection($resources), [
            'current_page' => $page->page,
            'per_page' => $page->perPage,
            'total' => $page->total,
            'last_page' => $page->lastPage,
        ]);
    }
}

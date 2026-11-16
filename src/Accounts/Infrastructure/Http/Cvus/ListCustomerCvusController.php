<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Http\Cvus;

use App\Http\ApiResponse;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use ValorePay\Accounts\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Accounts\Application\ListCustomerCvus\ListCustomerCvusCommand;
use ValorePay\Accounts\Application\ListCustomerCvus\ListCustomerCvusHandler;
use ValorePay\Accounts\Domain\Cvu\CvuFilters;

final class ListCustomerCvusController
{
    public function __construct(private readonly ListCustomerCvusHandler $handler) {}

    /**
     * @throws CustomerNotFoundException
     */
    public function __invoke(ListCustomerCvusRequest $request, string $customer): JsonResponse
    {
        $result = $this->handler->handle(new ListCustomerCvusCommand(
            new CvuFilters(
                $customer,
                $request->validated('search'),
                $request->has('active') ? $request->boolean('active') : null,
            ),
            $request->integer('page', 1),
            $request->integer('per_page', 20),
        ));
        $page = $result->page;
        $pendingCvu = $result->pendingCvu;

        return ApiResponse::paginated('Customer CVUs.', CvuListResource::collection($page->cvus), [
            'current_page' => $page->page,
            'per_page' => $page->perPage,
            'total' => $page->total,
            'last_page' => $page->lastPage,
            'pending_cvu' => $pendingCvu === null ? null : [
                'status' => $pendingCvu->status()->value,
                'attempts' => $pendingCvu->attempts(),
                'last_attempt_at' => $pendingCvu->lastAttemptAt()->format(DateTimeImmutable::ATOM),
            ],
        ]);
    }
}

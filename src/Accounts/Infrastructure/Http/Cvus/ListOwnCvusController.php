<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Http\Cvus;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Accounts\Application\ListOwnCvus\ListOwnCvusCommand;
use ValorePay\Accounts\Application\ListOwnCvus\ListOwnCvusHandler;

final class ListOwnCvusController
{
    public function __construct(private readonly ListOwnCvusHandler $handler) {}

    public function __invoke(ListOwnCvusRequest $request): JsonResponse
    {
        $authenticatedCustomer = $request->user('client') ?? throw new AuthenticationException;
        $page = $this->handler->handle(new ListOwnCvusCommand(
            (string) $authenticatedCustomer->getAuthIdentifier(),
            $request->integer('page', 1),
            $request->integer('per_page', 20),
        ));

        return ApiResponse::paginated('Own CVUs.', OwnCvuResource::collection($page->cvus), [
            'current_page' => $page->page,
            'per_page' => $page->perPage,
            'total' => $page->total,
            'last_page' => $page->lastPage,
        ]);
    }
}

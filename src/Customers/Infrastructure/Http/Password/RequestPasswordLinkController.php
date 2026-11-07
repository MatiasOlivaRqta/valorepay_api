<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Password;

use App\Http\ApiResponse;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use ValorePay\Customers\Application\RequestPasswordLink\RequestPasswordLinkCommand;
use ValorePay\Customers\Application\RequestPasswordLink\RequestPasswordLinkHandler;

final class RequestPasswordLinkController
{
    public function __construct(private readonly RequestPasswordLinkHandler $handler) {}

    /**
     * @throws ThrottleRequestsException
     * @throws ValidationException
     */
    public function __invoke(RequestPasswordLinkRequest $request): JsonResponse
    {
        $this->handler->handle(new RequestPasswordLinkCommand(
            (string) $request->validated('email'),
            now()->toDateTimeImmutable(),
        ));

        return ApiResponse::success('If the email belongs to an active customer, a new link was sent.', null, 202);
    }
}

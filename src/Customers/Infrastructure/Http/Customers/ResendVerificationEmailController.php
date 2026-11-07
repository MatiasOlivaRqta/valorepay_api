<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ValorePay\Customers\Application\ResendVerificationEmail\ResendVerificationEmailCommand;
use ValorePay\Customers\Application\ResendVerificationEmail\ResendVerificationEmailHandler;

final class ResendVerificationEmailController
{
    public function __construct(private readonly ResendVerificationEmailHandler $handler) {}

    public function __invoke(Request $request, string $customer): JsonResponse
    {
        $authenticatedAdmin = $request->user('admin') ?? throw new AuthenticationException;

        $sent = $this->handler->handle(new ResendVerificationEmailCommand(
            (string) $authenticatedAdmin->getAuthIdentifier(),
            (string) $request->ip(),
            $customer,
            now()->toDateTimeImmutable(),
        ));

        return ApiResponse::success('Verification email processed.', new VerificationEmailResource($sent));
    }
}

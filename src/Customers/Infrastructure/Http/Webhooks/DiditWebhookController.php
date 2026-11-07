<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Webhooks;

use App\Http\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use ValorePay\Customers\Application\ProcessKycWebhook\ProcessKycWebhookHandler;
use ValorePay\Customers\Infrastructure\IdentityVerification\Didit\DiditWebhookMapper;
use ValorePay\Customers\Infrastructure\IdentityVerification\Didit\DiditWebhookSignature;
use ValorePay\Customers\Infrastructure\IdentityVerification\Didit\InvalidWebhookSignatureException;

final class DiditWebhookController
{
    public function __construct(
        private readonly DiditWebhookSignature $signature,
        private readonly DiditWebhookMapper $mapper,
        private readonly ProcessKycWebhookHandler $handler,
    ) {}

    /**
     * @throws InvalidWebhookSignatureException
     * @throws ValidationException
     */
    public function __invoke(Request $request): JsonResponse
    {
        $this->signature->verify(
            $request->getContent(),
            $request->header('X-Signature'),
            $request->header('X-Timestamp'),
        );

        $payload = app(DiditWebhookRequest::class)->validated();
        $command = $this->mapper->toCommand($payload, (string) $request->ip(), now()->toDateTimeImmutable());

        if ($command !== null) {
            $this->handler->handle($command);
        }

        return ApiResponse::success('Webhook processed.', null);
    }
}

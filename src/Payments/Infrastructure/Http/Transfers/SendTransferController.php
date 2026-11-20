<?php

declare(strict_types=1);

namespace ValorePay\Payments\Infrastructure\Http\Transfers;

use App\Http\ApiResponse;
use Dedoc\Scramble\Attributes\HeaderParameter;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Application\Exceptions\InsufficientBalanceException;
use ValorePay\Customers\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Customers\Application\VerifyTwoFactorChallenge\TooManyTwoFactorAttemptsException;
use ValorePay\Payments\Application\Exceptions\BankUnavailableException;
use ValorePay\Payments\Application\Exceptions\DestinationNotFoundException;
use ValorePay\Payments\Application\Exceptions\IdempotencyKeyRequiredException;
use ValorePay\Payments\Application\Exceptions\IdempotencyKeyReusedException;
use ValorePay\Payments\Application\Exceptions\TransferRejectedException;
use ValorePay\Payments\Application\SendTransfer\SendTransferCommand;
use ValorePay\Payments\Application\SendTransfer\SendTransferHandler;
use ValorePay\Payments\Application\SendTransfer\TransferRequest;
use ValorePay\Payments\Domain\Transfer\TransferStatus;

final class SendTransferController
{
    public function __construct(private readonly SendTransferHandler $handler) {}

    /**
     * @throws IdempotencyKeyRequiredException
     * @throws IdempotencyKeyReusedException
     * @throws CvuNotFoundException
     * @throws InsufficientBalanceException
     * @throws InvalidTwoFactorCodeException
     * @throws TooManyTwoFactorAttemptsException
     * @throws DestinationNotFoundException
     * @throws TransferRejectedException
     * @throws BankUnavailableException
     */
    #[HeaderParameter('Idempotency-Key', required: true, type: 'string')]
    public function __invoke(SendTransferRequest $request): JsonResponse
    {
        $customer = $request->user('client') ?? throw new AuthenticationException;
        $transfer = $this->handler->handle(new SendTransferCommand(
            (string) $customer->getAuthIdentifier(),
            (string) $request->header('Idempotency-Key'),
            new TransferRequest(
                $request->validated('source_cvu_id'), $request->validated('destination'),
                $request->integer('amount_in_cents'), $request->validated('totp_code'),
            ),
        ));

        if ($transfer->status() === TransferStatus::Pending) {
            return ApiResponse::success('Transfer pending.', new TransferResource($transfer), 202);
        }

        return ApiResponse::success('Transfer sent.', new TransferResource($transfer), 201);
    }
}

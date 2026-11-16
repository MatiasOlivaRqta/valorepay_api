<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Http\Cvus;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\GetCurrentAdmin\AdminNotFoundException;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\TooManyTwoFactorAttemptsException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotEnabledException;
use ValorePay\Accounts\Application\CloseCvu\CloseCvuCommand;
use ValorePay\Accounts\Application\CloseCvu\CloseCvuHandler;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyClosedException;

final class CloseCvuController
{
    public function __construct(private readonly CloseCvuHandler $handler) {}

    /**
     * @throws CvuNotFoundException
     * @throws CvuAlreadyClosedException
     * @throws BankRejectedException
     * @throws BankUnavailableException
     * @throws InvalidTwoFactorCodeException
     * @throws TooManyTwoFactorAttemptsException
     * @throws AdminNotFoundException
     * @throws TwoFactorNotEnabledException
     */
    public function __invoke(CloseCvuRequest $request, string $customer, string $cvu): JsonResponse
    {
        $admin = $request->user('admin') ?? throw new AuthenticationException;
        $result = $this->handler->handle(new CloseCvuCommand(
            (string) $admin->getAuthIdentifier(),
            (string) $request->ip(),
            $customer,
            $cvu,
            $request->validated('code'),
        ));

        return ApiResponse::success('CVU closed.', new CvuListResource($result));
    }
}

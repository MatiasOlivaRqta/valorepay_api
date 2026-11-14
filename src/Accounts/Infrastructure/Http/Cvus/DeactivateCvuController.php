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
use ValorePay\Accounts\Application\DeactivateCvu\DeactivateCvuCommand;
use ValorePay\Accounts\Application\DeactivateCvu\DeactivateCvuHandler;
use ValorePay\Accounts\Application\Exceptions\CustomerDeactivatedException;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyInactiveException;

final class DeactivateCvuController
{
    public function __construct(private readonly DeactivateCvuHandler $handler) {}

    /**
     * @throws CvuNotFoundException
     * @throws CustomerDeactivatedException
     * @throws CvuAlreadyInactiveException
     * @throws InvalidTwoFactorCodeException
     * @throws TooManyTwoFactorAttemptsException
     * @throws AdminNotFoundException
     * @throws TwoFactorNotEnabledException
     */
    public function __invoke(DeactivateCvuRequest $request, string $customer, string $cvu): JsonResponse
    {
        $admin = $request->user('admin') ?? throw new AuthenticationException;
        $result = $this->handler->handle(new DeactivateCvuCommand(
            (string) $admin->getAuthIdentifier(),
            (string) $request->ip(),
            $customer,
            $cvu,
            $request->validated('code'),
        ));

        return ApiResponse::success('CVU deactivated.', new CvuListResource($result));
    }
}

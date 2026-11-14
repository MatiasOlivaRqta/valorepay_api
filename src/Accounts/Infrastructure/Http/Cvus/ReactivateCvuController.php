<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Http\Cvus;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use ValorePay\Accounts\Application\Exceptions\CustomerDeactivatedException;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Application\ReactivateCvu\ReactivateCvuCommand;
use ValorePay\Accounts\Application\ReactivateCvu\ReactivateCvuHandler;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyActiveException;

final class ReactivateCvuController
{
    public function __construct(private readonly ReactivateCvuHandler $handler) {}

    /**
     * @throws CvuNotFoundException
     * @throws CustomerDeactivatedException
     * @throws CvuAlreadyActiveException
     */
    public function __invoke(Request $request, string $customer, string $cvu): JsonResponse
    {
        $admin = $request->user('admin') ?? throw new AuthenticationException;
        $result = $this->handler->handle(new ReactivateCvuCommand(
            (string) $admin->getAuthIdentifier(),
            (string) $request->ip(),
            $customer,
            $cvu,
        ));

        return ApiResponse::success('CVU reactivated.', new CvuListResource($result));
    }
}

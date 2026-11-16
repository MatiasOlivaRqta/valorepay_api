<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Http\Cvus;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Accounts\Application\ChangeCvuAlias\ChangeCvuAliasCommand;
use ValorePay\Accounts\Application\ChangeCvuAlias\ChangeCvuAliasHandler;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;

final class ChangeCvuAliasController
{
    public function __construct(private readonly ChangeCvuAliasHandler $handler) {}

    /**
     * @throws CvuNotFoundException
     * @throws AliasAlreadyTakenException
     * @throws BankUnavailableException
     * @throws BankRejectedException
     */
    public function __invoke(ChangeCvuAliasRequest $request, string $customer, string $cvu): JsonResponse
    {
        $admin = $request->user('admin') ?? throw new AuthenticationException;
        $result = $this->handler->handle(new ChangeCvuAliasCommand(
            (string) $admin->getAuthIdentifier(),
            (string) $request->ip(),
            $customer,
            $cvu,
            $request->validated('alias'),
        ));

        return ApiResponse::success('CVU alias changed.', new CvuListResource($result));
    }
}

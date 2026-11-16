<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Http\Cvus;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;
use ValorePay\Accounts\Application\Exceptions\CustomerNotActiveException;
use ValorePay\Accounts\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Accounts\Application\Exceptions\CustomerWithoutTaxIdException;
use ValorePay\Accounts\Application\RequestCustomerCvu\RequestCustomerCvuCommand;
use ValorePay\Accounts\Application\RequestCustomerCvu\RequestCustomerCvuHandler;

final class OpenCustomerCvuController
{
    public function __construct(private readonly RequestCustomerCvuHandler $handler) {}

    /**
     * @throws CustomerNotFoundException
     * @throws CustomerNotActiveException
     * @throws CustomerWithoutTaxIdException
     * @throws AliasAlreadyTakenException
     * @throws BankUnavailableException
     * @throws BankRejectedException
     */
    public function __invoke(OpenCustomerCvuRequest $request, string $customer): JsonResponse
    {
        $admin = $request->user('admin') ?? throw new AuthenticationException;
        $cvu = $this->handler->handle(new RequestCustomerCvuCommand(
            (string) $admin->getAuthIdentifier(),
            (string) $request->ip(),
            $customer,
            $request->validated('alias'),
        ));

        return ApiResponse::success('CVU created.', new CvuListResource($cvu), 201);
    }
}

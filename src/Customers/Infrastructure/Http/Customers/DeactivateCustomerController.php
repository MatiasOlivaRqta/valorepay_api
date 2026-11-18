<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use ValorePay\Customers\Application\DeactivateCustomer\CustomerDeactivationInProgressException;
use ValorePay\Customers\Application\DeactivateCustomer\CvuFate;
use ValorePay\Customers\Application\DeactivateCustomer\DeactivateCustomerCommand;
use ValorePay\Customers\Application\DeactivateCustomer\DeactivateCustomerHandler;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerAlreadyDeactivatedException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerPendingActivationException;

final class DeactivateCustomerController
{
    public function __construct(private readonly DeactivateCustomerHandler $handler) {}

    /**
     * @throws AuthenticationException
     * @throws MissingAbilityException
     * @throws CustomerNotFoundException
     * @throws CustomerAlreadyDeactivatedException
     * @throws CustomerPendingActivationException
     * @throws CustomerDeactivationInProgressException
     */
    public function __invoke(DeactivateCustomerRequest $request, string $customer): JsonResponse
    {
        $authenticatedAdmin = $request->user('admin') ?? throw new AuthenticationException;

        $deactivated = $this->handler->handle(new DeactivateCustomerCommand(
            (string) $authenticatedAdmin->getAuthIdentifier(),
            (string) $request->ip(),
            $customer,
            now()->toDateTimeImmutable(),
            CvuFate::from($request->validated('cvu_fate')),
            $request->validated('code'),
        ));

        return ApiResponse::success('Customer deactivated.', new CustomerResource($deactivated));
    }
}

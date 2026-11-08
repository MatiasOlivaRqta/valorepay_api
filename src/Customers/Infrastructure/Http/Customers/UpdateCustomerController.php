<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use App\Http\ApiResponse;
use DateTimeImmutable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;
use ValorePay\Customers\Application\UpdateCustomer\UpdateCustomerCommand;
use ValorePay\Customers\Application\UpdateCustomer\UpdateCustomerHandler;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerAlreadyDeactivatedException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerUnderageException;
use ValorePay\Customers\Domain\Customer\Gender;

final class UpdateCustomerController
{
    public function __construct(private readonly UpdateCustomerHandler $handler) {}

    /**
     * @throws AuthenticationException
     * @throws MissingAbilityException
     * @throws CustomerNotFoundException
     * @throws CustomerAlreadyDeactivatedException
     * @throws CustomerUnderageException
     * @throws VerificationEmailFailedException
     */
    public function __invoke(UpdateCustomerRequest $request, string $customer): JsonResponse
    {
        $authenticatedAdmin = $request->user('admin') ?? throw new AuthenticationException;

        $profile = new CustomerProfile(
            CustomerType::from($request->validated('type')),
            $request->validated('nick'),
            $request->validated('first_name'),
            $request->validated('last_name'),
            $request->validated('dob') !== null ? new DateTimeImmutable($request->validated('dob')) : null,
            $request->enum('gender', Gender::class),
            $request->boolean('is_pep'),
        );

        $result = $this->handler->handle(new UpdateCustomerCommand(
            (string) $authenticatedAdmin->getAuthIdentifier(),
            (string) $request->ip(),
            $customer,
            $request->validated('email'),
            $profile,
            now()->toDateTimeImmutable(),
        ));

        return ApiResponse::success('Customer updated.', new UpdatedCustomerResource($result));
    }
}

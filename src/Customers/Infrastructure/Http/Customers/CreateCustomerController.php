<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use App\Http\ApiResponse;
use DateTimeImmutable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Customers\Application\CreateCustomer\CreateCustomerCommand;
use ValorePay\Customers\Application\CreateCustomer\CreateCustomerHandler;
use ValorePay\Customers\Domain\Customer\CustomerProfile;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerUnderageException;
use ValorePay\Customers\Domain\Customer\Gender;

final class CreateCustomerController
{
    public function __construct(private readonly CreateCustomerHandler $handler) {}

    /** @throws CustomerUnderageException */
    public function __invoke(CreateCustomerRequest $request): JsonResponse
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

        $result = $this->handler->handle(new CreateCustomerCommand(
            (string) $authenticatedAdmin->getAuthIdentifier(),
            (string) $request->ip(),
            $request->validated('email'),
            $profile,
            now: now()->toDateTimeImmutable(),
        ));

        return ApiResponse::success('Customer created.', new CreatedCustomerResource($result), 201);
    }
}

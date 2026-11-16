<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Customers\Domain\Customer\Customer;

/** @property Customer $resource */
final class CustomerListResource extends JsonResource
{
    public function __construct(Customer $customer, private readonly bool $cvuCreationFailed)
    {
        parent::__construct($customer);
    }

    /** @return array<string, string|bool|null> */
    public function toArray(Request $request): array
    {
        $customer = $this->resource;

        return [
            'id' => $customer->id()->value,
            'type' => $customer->profile()->type->value,
            'nick' => $customer->profile()->nick,
            'first_name' => $customer->firstName(),
            'last_name' => $customer->lastName(),
            'dob' => $customer->profile()->dob?->format('Y-m-d'),
            'gender' => $customer->profile()->gender?->value,
            'is_pep' => $customer->profile()->isPep,
            'email_verified_at' => $customer->emailVerifiedAt()?->format(DATE_ATOM),
            'email' => $customer->email(),
            'active' => $customer->active(),
            'transfer' => $customer->transfer(),
            'deleted_at' => $customer->deletedAt()?->format(DATE_ATOM),
            'cvu_creation_failed' => (bool) $this->cvuCreationFailed,
        ];
    }
}

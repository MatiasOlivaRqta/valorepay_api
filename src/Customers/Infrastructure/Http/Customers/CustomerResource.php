<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Customers\Domain\Customer\Customer;

/** @property Customer $resource */
final class CustomerResource extends JsonResource
{
    /** @return array<string, string|bool> */
    public function toArray(Request $request): array
    {
        $customer = $this->resource;

        return [
            'id' => $customer->id()->value,
            'first_name' => $customer->firstName(),
            'last_name' => $customer->lastName(),
            'email' => $customer->email(),
            'active' => $customer->active(),
        ];
    }
}

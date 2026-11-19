<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Customers\Domain\Customer\Customer;

final class ClientResource extends JsonResource
{
    /** @return array<string, string|null> */
    public function toArray(Request $request): array
    {
        $customer = $this->resource;
        assert($customer instanceof Customer);

        return [
            'id' => $customer->id()->value,
            'email' => $customer->email(),
            'first_name' => $customer->firstName(),
            'last_name' => $customer->lastName(),
        ];
    }
}

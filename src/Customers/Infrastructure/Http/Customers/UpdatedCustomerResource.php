<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Customers\Application\UpdateCustomer\UpdateCustomerResult;

/** @property UpdateCustomerResult $resource */
final class UpdatedCustomerResource extends JsonResource
{
    /** @return array<string, string|bool|null> */
    public function toArray(Request $request): array
    {
        $result = $this->resource;

        return [
            ...(new CustomerResource($result->customer))->toArray($request),
            'confirmation_link_sent' => $result->confirmationLinkSent,
        ];
    }
}

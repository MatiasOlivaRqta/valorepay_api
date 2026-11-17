<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Http\Fees;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Fees\Domain\Fee\Fee;

final class FeeResource extends JsonResource
{
    public function __construct(
        private readonly Fee $fee,
        private readonly ?string $customerEmail = null,
        private readonly ?string $cvu = null,
    ) {
        parent::__construct($fee);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->fee->id()->value,
            'customer_id' => $this->fee->customerId(),
            'customer_email' => $this->customerEmail,
            'cvu_id' => $this->fee->cvuId(),
            'cvu' => $this->cvu,
            'type' => $this->fee->terms()->type->value,
            'method' => $this->fee->terms()->method->value,
            'fee_percentage' => $this->fee->terms()->percentage->basisPoints,
            'fee_fix' => $this->fee->terms()->fixedFee->cents,
            'active' => $this->fee->isActive(),
            'requested_by' => $this->fee->requestedBy(),
        ];
    }
}

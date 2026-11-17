<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Http\Fees;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Fees\Application\ListFees\FeeListItem;

final class FeeListResource extends JsonResource
{
    public function __construct(private readonly FeeListItem $item)
    {
        parent::__construct($item);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $fee = $this->item->fee;

        return [
            'id' => $fee->id()->value,
            'level' => $fee->cvuId() !== null ? 'account' : ($fee->customerId() !== null ? 'customer' : 'default'),
            'customer_id' => $fee->customerId(),
            'customer_email' => $this->item->customerEmail,
            'customer_active' => $this->item->customerActive,
            'cvu_id' => $fee->cvuId(),
            'cvu' => $this->item->cvu,
            'type' => $fee->terms()->type->value,
            'method' => $fee->terms()->method->value,
            'fee_percentage' => $fee->terms()->percentage->basisPoints,
            'fee_fix' => $fee->terms()->fixedFee->cents,
            'active' => $fee->isActive(),
            'requested_by' => $fee->requestedBy(),
        ];
    }
}

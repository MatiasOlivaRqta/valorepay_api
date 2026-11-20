<?php

declare(strict_types=1);

namespace ValorePay\Payments\Infrastructure\Http\Transfers;

use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Payments\Domain\Transfer\Transfer;

/** @mixin Transfer */
final class TransferResource extends JsonResource
{
    public function __construct(private readonly Transfer $transfer)
    {
        parent::__construct($transfer);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->transfer->id()->value,
            'status' => $this->transfer->status()->value,
            'source_cvu_id' => $this->transfer->details()->sourceCvuId,
            'destination_cvu' => $this->transfer->details()->destinationCvu,
            'destination_alias' => $this->transfer->details()->destinationAlias,
            'amount_in_cents' => $this->transfer->details()->amountInCents,
            'created_at' => $this->transfer->createdAt()->format(DateTimeImmutable::ATOM),
        ];
    }
}

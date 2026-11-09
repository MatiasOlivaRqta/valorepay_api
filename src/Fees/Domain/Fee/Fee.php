<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee;

use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyActiveException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyInactiveException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeNotActiveException;

final class Fee
{
    public function __construct(
        private readonly FeeId $id,
        private FeeTerms $terms,
        private readonly string $requestedBy,
        private readonly ?string $customerId,
        private readonly ?string $cvuId,
        private bool $active,
    ) {}

    public static function createDefault(FeeId $id, FeeTerms $terms, string $requestedBy): self
    {
        return new self($id, $terms, $requestedBy, null, null, true);
    }

    public static function createForCustomer(FeeId $id, FeeTerms $terms, string $requestedBy, string $customerId): self
    {
        return new self($id, $terms, $requestedBy, $customerId, null, true);
    }

    public function id(): FeeId
    {
        return $this->id;
    }

    public function customerId(): ?string
    {
        return $this->customerId;
    }

    public function cvuId(): ?string
    {
        return $this->cvuId;
    }

    public function terms(): FeeTerms
    {
        return $this->terms;
    }

    public function changeTerms(FeePercentage $percentage, FixedFee $fixedFee): void
    {
        if (! $this->active) {
            throw new FeeNotActiveException;
        }

        $this->terms = new FeeTerms($this->terms->type, $this->terms->method, $percentage, $fixedFee);
    }

    public function deactivate(): void
    {
        if (! $this->active) {
            throw new FeeAlreadyInactiveException;
        }

        $this->active = false;
    }

    public function reactivate(): void
    {
        if ($this->active) {
            throw new FeeAlreadyActiveException;
        }

        $this->active = true;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function requestedBy(): string
    {
        return $this->requestedBy;
    }

    /** @return array<string, mixed> */
    public function auditSnapshot(): array
    {
        return [
            'customer_id' => $this->customerId(),
            'cvu_id' => $this->cvuId(),
            'type' => $this->terms->type->value,
            'method' => $this->terms->method->value,
            'fee_percentage' => $this->terms->percentage->basisPoints,
            'fee_fix' => $this->terms->fixedFee->cents,
            'active' => $this->isActive(),
            'requested_by' => $this->requestedBy,
        ];
    }
}

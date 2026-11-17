<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee;

use ValorePay\Fees\Domain\Fee\Exceptions\FeeAccountWithoutCustomerException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyActiveException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyInactiveException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeNotActiveException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeNotDeactivatedWithCustomerException;

final class Fee
{
    public function __construct(
        private readonly FeeId $id,
        private FeeTerms $terms,
        private readonly string $requestedBy,
        private ?string $customerId,
        private ?string $cvuId,
        private bool $active,
        private bool $deactivatedWithCustomer = false,
    ) {}

    public static function createDefault(FeeId $id, FeeTerms $terms, string $requestedBy): self
    {
        return new self($id, $terms, $requestedBy, null, null, true);
    }

    public static function createForCustomer(FeeId $id, FeeTerms $terms, string $requestedBy, string $customerId): self
    {
        return new self($id, $terms, $requestedBy, $customerId, null, true);
    }

    public static function createForAccount(FeeId $id, FeeTerms $terms, string $requestedBy, string $customerId, string $cvuId): self
    {
        return new self($id, $terms, $requestedBy, $customerId, $cvuId, true);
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

    public function reassign(FeeTerms $terms, ?string $customerId, ?string $cvuId): void
    {
        if (! $this->active) {
            throw new FeeNotActiveException;
        }

        if ($cvuId !== null && $customerId === null) {
            throw new FeeAccountWithoutCustomerException;
        }

        $this->terms = $terms;
        $this->customerId = $customerId;
        $this->cvuId = $cvuId;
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

    public function isDeactivatedWithCustomer(): bool
    {
        return $this->deactivatedWithCustomer;
    }

    public function deactivateWithCustomer(): void
    {
        $this->deactivate();
        $this->deactivatedWithCustomer = true;
    }

    public function reactivateWithCustomer(): void
    {
        if (! $this->deactivatedWithCustomer) {
            throw new FeeNotDeactivatedWithCustomerException;
        }

        $this->active = true;
        $this->deactivatedWithCustomer = false;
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
            'deactivated_with_customer' => $this->isDeactivatedWithCustomer(),
            'requested_by' => $this->requestedBy,
        ];
    }
}

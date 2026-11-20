<?php

declare(strict_types=1);

namespace ValorePay\Payments\Domain\Transfer;

use DateTimeImmutable;
use ValorePay\Payments\Domain\Transfer\Exceptions\InvalidTransferTransitionException;

final readonly class Transfer
{
    private function __construct(private TransferId $id, private TransferState $state) {}

    public static function start(TransferId $id, NewTransfer $details): self
    {
        if ($details->amountInCents <= 0) {
            throw new \InvalidArgumentException('The amount must be positive.');
        }

        return new self($id, new TransferState($details, TransferStatus::Pending, null, new DateTimeImmutable));
    }

    public static function restore(TransferId $id, TransferState $state): self
    {
        return new self($id, $state);
    }

    public function markSent(string $bankTransferId): self
    {
        return $this->transition(TransferStatus::Sent, $bankTransferId);
    }

    public function markFailed(): self
    {
        return $this->transition(TransferStatus::Failed, null);
    }

    private function transition(TransferStatus $status, ?string $bankTransferId): self
    {
        if ($this->status() !== TransferStatus::Pending) {
            throw new InvalidTransferTransitionException;
        }

        return new self($this->id, new TransferState($this->details(), $status, $bankTransferId, $this->createdAt()));
    }

    public function id(): TransferId
    {
        return $this->id;
    }

    public function details(): NewTransfer
    {
        return $this->state->details;
    }

    public function status(): TransferStatus
    {
        return $this->state->status;
    }

    public function bankTransferId(): ?string
    {
        return $this->state->bankTransferId;
    }

    public function createdAt(): DateTimeImmutable
    {
        return $this->state->createdAt;
    }
}

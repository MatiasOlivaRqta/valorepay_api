<?php

declare(strict_types=1);

namespace ValorePay\Payments\Application\SendTransfer;

use ValorePay\Payments\Application\Contracts\OutgoingTransfer;
use ValorePay\Payments\Application\Contracts\SourceCvu;
use ValorePay\Payments\Application\Contracts\TransactionManagerInterface;
use ValorePay\Payments\Application\Contracts\TransferLedgerRecord;
use ValorePay\Payments\Application\Exceptions\DuplicateTransferException;
use ValorePay\Payments\Application\Exceptions\IdempotencyKeyReusedException;
use ValorePay\Payments\Application\Exceptions\TransferRejectedException;
use ValorePay\Payments\Application\Exceptions\TransferTimedOutException;
use ValorePay\Payments\Domain\Transfer\NewTransfer;
use ValorePay\Payments\Domain\Transfer\Transfer;
use ValorePay\Payments\Domain\Transfer\TransferId;
use ValorePay\Payments\Domain\Transfer\TransferRepositoryInterface;
use ValorePay\Payments\Domain\Transfer\TransferStatus;

final class SendTransferHandler
{
    public function __construct(
        private readonly TransferRepositoryInterface $transfers,
        private readonly SendTransferServices $services,
        private readonly TransactionManagerInterface $transactions,
    ) {}

    public function handle(SendTransferCommand $command): Transfer
    {
        $existing = $this->transfers->findByIdempotencyKey($command->customerId, $command->idempotencyKey);

        if ($existing !== null) {
            return $this->replay($existing, $command);
        }

        $this->services->twoFactor->confirm($command->customerId, $command->request->totpCode);
        $source = $this->services->cvus->find($command->customerId, $command->request->sourceCvuId);
        $destination = $this->services->bank->findAccount($source->provider, $command->request->destination);
        $transfer = Transfer::start(TransferId::generate(), new NewTransfer(
            $command->customerId, $source->id, $destination->cvu, $destination->alias,
            $destination->cuit, $command->request->amountInCents, $command->idempotencyKey, $command->request->hash(),
        ));

        try {
            $this->reserve($transfer, $source);
        } catch (DuplicateTransferException) {
            $existing = $this->transfers->findByIdempotencyKey($command->customerId, $command->idempotencyKey)
                ?? throw new DuplicateTransferException;

            return $this->replay($existing, $command);
        }

        try {
            $bankTransferId = $this->services->bank->send(new OutgoingTransfer(
                $transfer->id()->value, $source->provider, $source->number, $destination, $transfer->details()->amountInCents,
            ));
        } catch (TransferTimedOutException) {
            return $transfer;
        } catch (TransferRejectedException $exception) {
            $this->reverse($transfer, $source);

            throw $exception;
        }

        $sent = $transfer->markSent($bankTransferId);
        $this->transfers->save($sent);

        return $sent;
    }

    private function replay(Transfer $transfer, SendTransferCommand $command): Transfer
    {
        if (! hash_equals($transfer->details()->requestHash, $command->request->hash())) {
            throw new IdempotencyKeyReusedException;
        }

        if ($transfer->status() === TransferStatus::Failed) {
            throw new TransferRejectedException;
        }

        return $transfer;
    }

    private function reserve(Transfer $transfer, SourceCvu $source): void
    {
        $this->transactions->run(function () use ($transfer, $source): void {
            $this->transfers->add($transfer);
            $details = $transfer->details();
            $this->services->cvus->debit($details->customerId, $source->id, $details->amountInCents);
            $this->services->ledger->record(new TransferLedgerRecord(
                $transfer->id()->value, $source->id, $source->provider, $details->amountInCents,
            ));
        });
    }

    private function reverse(Transfer $transfer, SourceCvu $source): void
    {
        $this->transactions->run(function () use ($transfer, $source): void {
            $this->services->cvus->credit($source->id, $transfer->details()->amountInCents);
            $this->services->ledger->record(new TransferLedgerRecord(
                $transfer->id()->value, $source->id, $source->provider, $transfer->details()->amountInCents, true,
            ));
            $this->transfers->save($transfer->markFailed());
        });
    }
}

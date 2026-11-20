<?php

declare(strict_types=1);

namespace ValorePay\Payments\Infrastructure\Persistence\Eloquent;

use DateTimeImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use ValorePay\Payments\Application\Exceptions\DuplicateTransferException;
use ValorePay\Payments\Domain\Transfer\NewTransfer;
use ValorePay\Payments\Domain\Transfer\Transfer;
use ValorePay\Payments\Domain\Transfer\TransferId;
use ValorePay\Payments\Domain\Transfer\TransferRepositoryInterface;
use ValorePay\Payments\Domain\Transfer\TransferState;
use ValorePay\Payments\Domain\Transfer\TransferStatus;

final class EloquentTransferRepository implements TransferRepositoryInterface
{
    public function findByIdempotencyKey(string $customerId, string $key): ?Transfer
    {
        $row = DB::table('transfers')->where('customer_id', $customerId)->where('idempotency_key', $key)->first();

        if ($row === null) {
            return null;
        }

        return Transfer::restore(new TransferId($row->id), new TransferState(
            new NewTransfer(
                $row->customer_id, $row->source_cvu_id, $row->destination_cvu,
                $row->destination_alias, $row->destination_cuit, (int) $row->amount_in_cents,
                $row->idempotency_key, $row->request_hash,
            ),
            TransferStatus::from($row->status), $row->bank_transfer_id, new DateTimeImmutable($row->created_at),
        ));
    }

    public function add(Transfer $transfer): void
    {
        $details = $transfer->details();

        try {
            DB::table('transfers')->insert([
                'id' => $transfer->id()->value,
                'customer_id' => $details->customerId,
                'source_cvu_id' => $details->sourceCvuId,
                'destination_cvu' => $details->destinationCvu,
                'destination_alias' => $details->destinationAlias,
                'destination_cuit' => $details->destinationCuit,
                'amount_in_cents' => $details->amountInCents,
                'status' => $transfer->status()->value,
                'bank_transfer_id' => $transfer->bankTransferId(),
                'idempotency_key' => $details->idempotencyKey,
                'request_hash' => $details->requestHash,
                'created_at' => $transfer->createdAt(),
                'updated_at' => $transfer->createdAt(),
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            throw new DuplicateTransferException(previous: $exception);
        }
    }

    public function save(Transfer $transfer): void
    {
        DB::table('transfers')->where('id', $transfer->id()->value)->where('status', TransferStatus::Pending->value)->update([
            'status' => $transfer->status()->value,
            'bank_transfer_id' => $transfer->bankTransferId(),
            'updated_at' => now(),
        ]);
    }
}

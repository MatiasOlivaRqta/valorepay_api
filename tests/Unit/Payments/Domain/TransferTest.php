<?php

declare(strict_types=1);

use ValorePay\Payments\Domain\Transfer\Exceptions\InvalidTransferTransitionException;
use ValorePay\Payments\Domain\Transfer\NewTransfer;
use ValorePay\Payments\Domain\Transfer\Transfer;
use ValorePay\Payments\Domain\Transfer\TransferId;
use ValorePay\Payments\Domain\Transfer\TransferStatus;

function pendingTransfer(): Transfer
{
    return Transfer::start(TransferId::generate(), new NewTransfer(
        customerId: 'customer-1',
        sourceCvuId: 'cvu-1',
        destinationCvu: '0000123400000000000099',
        destinationAlias: null,
        destinationCuit: '20123456786',
        amountInCents: 40000,
        idempotencyKey: 'key-1',
        requestHash: 'hash-1',
    ));
}

it('starts pending and can be marked sent', function (): void {
    $transfer = pendingTransfer();

    $sent = $transfer->markSent('bank-transfer-1');

    expect($transfer->status())->toBe(TransferStatus::Pending)
        ->and($sent->status())->toBe(TransferStatus::Sent);
});

it('can be marked failed while pending', function (): void {
    expect(pendingTransfer()->markFailed()->status())->toBe(TransferStatus::Failed);
});

it('cannot leave the sent status', function (): void {
    pendingTransfer()->markSent('bank-transfer-1')->markFailed();
})->throws(InvalidTransferTransitionException::class);

it('cannot leave the failed status', function (): void {
    pendingTransfer()->markFailed()->markSent('bank-transfer-1');
})->throws(InvalidTransferTransitionException::class);

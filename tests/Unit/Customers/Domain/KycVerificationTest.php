<?php

declare(strict_types=1);

use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\KycVerification\KycDecision;
use ValorePay\Customers\Domain\KycVerification\KycVerification;
use ValorePay\Customers\Domain\KycVerification\KycVerificationId;

function startedVerification(): KycVerification
{
    return KycVerification::start(
        new KycVerificationId('7a1b2c3d-4e5f-4a6b-8c7d-9e0f1a2b3c4d'),
        new CustomerId('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11'),
        '11111111-2222-4333-8444-555555555555',
    );
}

it('starts a Didit verification as not started and without a decision', function (): void {
    $verification = startedVerification();

    expect($verification->id()->value)->toBe('7a1b2c3d-4e5f-4a6b-8c7d-9e0f1a2b3c4d')
        ->and($verification->customerId()->value)->toBe('0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11')
        ->and($verification->sessionId())->toBe('11111111-2222-4333-8444-555555555555')
        ->and($verification->provider())->toBe('didit')
        ->and($verification->decision())->toEqual(new KycDecision('Not Started', null, null))
        ->and($verification->decisionAt())->toBeNull();
});

it('records the status, the decision and when it was received', function (): void {
    $receivedAt = new DateTimeImmutable('2026-11-07 12:00:00');

    $verification = startedVerification()->recordStatus(
        new KycDecision('Declined', 'DOCUMENT_EXPIRED', 'The document is expired.'),
        $receivedAt,
    );

    expect($verification->decision())->toEqual(new KycDecision('Declined', 'DOCUMENT_EXPIRED', 'The document is expired.'))
        ->and($verification->decisionAt())->toEqual($receivedAt)
        ->and($verification->sessionId())->toBe('11111111-2222-4333-8444-555555555555');
});

<?php

declare(strict_types=1);

use ValorePay\Accounts\Domain\PendingCvu\PendingCvu;
use ValorePay\Accounts\Domain\PendingCvu\PendingCvuStatus;

const PENDING_CVU_CUSTOMER_ID = '0b7f3a52-3f1e-4c7a-9a55-2f6f1d0c8e11';

it('registers a pending CVU with one attempt', function (): void {
    $now = new DateTimeImmutable('2026-11-16 10:00:00');

    $pending = PendingCvu::register(PENDING_CVU_CUSTOMER_ID, $now);

    expect($pending->customerId())->toBe(PENDING_CVU_CUSTOMER_ID)
        ->and($pending->status())->toBe(PendingCvuStatus::Pending)
        ->and($pending->attempts())->toBe(1)
        ->and($pending->lastAttemptAt())->toEqual($now);
});

it('records a failed attempt', function (): void {
    $retriedAt = new DateTimeImmutable('2026-11-16 10:00:30');

    $pending = PendingCvu::register(PENDING_CVU_CUSTOMER_ID, new DateTimeImmutable('2026-11-16 10:00:00'))
        ->recordFailedAttempt($retriedAt);

    expect($pending->status())->toBe(PendingCvuStatus::Pending)
        ->and($pending->attempts())->toBe(2)
        ->and($pending->lastAttemptAt())->toEqual($retriedAt);
});

it('marks it as failed', function (): void {
    $pending = PendingCvu::register(PENDING_CVU_CUSTOMER_ID, new DateTimeImmutable('2026-11-16 10:00:00'))
        ->markFailed();

    expect($pending->status())->toBe(PendingCvuStatus::Failed)
        ->and($pending->attempts())->toBe(1);
});

<?php

declare(strict_types=1);

use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryCommand;
use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryHandler;
use ValorePay\Audit\Domain\AuditEntry\AuditEntry;
use ValorePay\Audit\Domain\AuditEntry\AuditEntryRepositoryInterface;
use ValorePay\Audit\Domain\AuditEntry\AuditTarget;
use ValorePay\Audit\Domain\AuditEntry\TargetType;

final class InMemoryAuditEntries implements AuditEntryRepositoryInterface
{
    /** @var list<AuditEntry> */
    public array $entries = [];

    public function append(AuditEntry $entry): void
    {
        $this->entries[] = $entry;
    }
}

it('stores the target and the values when they are given', function (): void {
    $entries = new InMemoryAuditEntries;

    (new RecordAuditEntryHandler($entries))->handle(new RecordAuditEntryCommand(
        actorType: 'customer',
        actorId: 'customer-1',
        action: 'customer_activated',
        ipAddress: '203.0.113.10',
        targetType: 'customer',
        targetId: 'customer-1',
        oldValues: ['active' => false],
        newValues: ['active' => true],
    ));

    expect($entries->entries[0]->target())->toEqual(new AuditTarget(TargetType::Customer, 'customer-1'))
        ->and($entries->entries[0]->oldValues())->toBe(['active' => false])
        ->and($entries->entries[0]->newValues())->toBe(['active' => true]);
});

it('leaves the target and the values empty when they are not given', function (): void {
    $entries = new InMemoryAuditEntries;

    (new RecordAuditEntryHandler($entries))->handle(new RecordAuditEntryCommand('admin', 'admin-1', 'logged_in', '203.0.113.10'));

    expect($entries->entries[0]->target())->toBeNull()
        ->and($entries->entries[0]->oldValues())->toBeNull()
        ->and($entries->entries[0]->newValues())->toBeNull();
});

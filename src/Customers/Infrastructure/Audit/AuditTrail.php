<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Audit;

use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryCommand;
use ValorePay\Audit\Application\RecordAuditEntry\RecordAuditEntryHandler;
use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\CustomerChange;
use ValorePay\Customers\Domain\Customer\Customer;

final class AuditTrail implements CustomerAuditTrailInterface
{
    private const ACTOR_TYPE = 'admin';

    private const CUSTOMER_ACTOR_TYPE = 'customer';

    private const TARGET_TYPE = 'customer';

    private const ACTION = 'customer_created';

    private const CUSTOMER_ACTIVATED = 'customer_activated';

    private const CUSTOMER_DEACTIVATED = 'customer_deactivated';

    private const CUSTOMER_REACTIVATED = 'customer_reactivated';

    private const CUSTOMER_UPDATED = 'customer_updated';

    private const VERIFICATION_EMAIL_RESENT = 'verification_email_resent';

    private const VERIFICATION_EMAIL_RESEND_FAILED = 'verification_email_resend_failed';

    public function __construct(private readonly RecordAuditEntryHandler $handler) {}

    public function recordCustomerCreated(string $adminId, string $ipAddress, Customer $customer): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::ACTION,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $customer->id()->value,
            newValues: $customer->auditSnapshot(),
        ));
    }

    public function recordCustomerActivated(Customer $before, Customer $after, string $ipAddress): void
    {
        $beforeSnapshot = $before->auditSnapshot();
        $afterSnapshot = $after->auditSnapshot();
        $oldValues = [];
        $newValues = [];

        foreach ($beforeSnapshot as $key => $value) {
            if ($value !== $afterSnapshot[$key]) {
                $oldValues[$key] = $value;
                $newValues[$key] = $afterSnapshot[$key];
            }
        }

        $this->handler->handle(new RecordAuditEntryCommand(
            self::CUSTOMER_ACTOR_TYPE,
            $after->id()->value,
            self::CUSTOMER_ACTIVATED,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $after->id()->value,
            oldValues: $oldValues,
            newValues: $newValues,
        ));
    }

    public function recordCustomerDeactivated(string $adminId, string $ipAddress, CustomerChange $change): void
    {
        $diff = $this->statusDiff($change);

        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::CUSTOMER_DEACTIVATED,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $change->after->id()->value,
            oldValues: $diff['oldValues'],
            newValues: $diff['newValues'],
        ));
    }

    public function recordCustomerReactivated(string $adminId, string $ipAddress, CustomerChange $change): void
    {
        $diff = $this->statusDiff($change);

        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::CUSTOMER_REACTIVATED,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $change->after->id()->value,
            oldValues: $diff['oldValues'],
            newValues: $diff['newValues'],
        ));
    }

    public function recordCustomerUpdated(string $adminId, string $ipAddress, CustomerChange $change): void
    {
        $beforeSnapshot = $this->editableSnapshot($change->before);
        $afterSnapshot = $this->editableSnapshot($change->after);
        $oldValues = [];
        $newValues = [];

        foreach ($beforeSnapshot as $key => $value) {
            if ($value !== $afterSnapshot[$key]) {
                $oldValues[$key] = $value;
                $newValues[$key] = $afterSnapshot[$key];
            }
        }

        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::CUSTOMER_UPDATED,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $change->after->id()->value,
            oldValues: $oldValues,
            newValues: $newValues,
        ));
    }

    /** @return array<string, string|bool|null> */
    private function editableSnapshot(Customer $customer): array
    {
        $profile = $customer->profile();

        return [
            'type' => $profile->type->value,
            'email' => $customer->email(),
            'nick' => $profile->nick,
            'first_name' => $profile->firstName,
            'last_name' => $profile->lastName,
            'dob' => $profile->dob?->format('Y-m-d'),
            'gender' => $profile->gender?->value,
            'is_pep' => $profile->isPep,
        ];
    }

    /** @return array{oldValues: array<string, bool>, newValues: array<string, bool>} */
    private function statusDiff(CustomerChange $change): array
    {
        $beforeSnapshot = [
            'active' => $change->before->active(),
            'transfer' => $change->before->transfer(),
            'deleted' => $change->before->deletedAt() !== null,
        ];
        $afterSnapshot = [
            'active' => $change->after->active(),
            'transfer' => $change->after->transfer(),
            'deleted' => $change->after->deletedAt() !== null,
        ];
        $oldValues = [];
        $newValues = [];

        foreach ($beforeSnapshot as $key => $value) {
            if ($value !== $afterSnapshot[$key]) {
                $oldValues[$key] = $value;
                $newValues[$key] = $afterSnapshot[$key];
            }
        }

        return ['oldValues' => $oldValues, 'newValues' => $newValues];
    }

    public function recordVerificationEmailResent(string $adminId, string $ipAddress, string $customerId): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::VERIFICATION_EMAIL_RESENT,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $customerId,
        ));
    }

    public function recordVerificationEmailResendFailed(string $adminId, string $ipAddress, string $customerId): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::VERIFICATION_EMAIL_RESEND_FAILED,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $customerId,
        ));
    }
}

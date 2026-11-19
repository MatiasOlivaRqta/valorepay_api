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

    private const CUSTOMER_EMAIL_CONFIRMED = 'customer_email_confirmed';

    private const CUSTOMER_LOGGED_OUT = 'customer_logged_out';

    private const CUSTOMER_RECOVERY_CODE_USED = 'customer_recovery_code_used';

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
        $diff = $this->changedValues($before->auditSnapshot(), $after->auditSnapshot());

        $this->handler->handle(new RecordAuditEntryCommand(
            self::CUSTOMER_ACTOR_TYPE,
            $after->id()->value,
            self::CUSTOMER_ACTIVATED,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $after->id()->value,
            oldValues: $diff['oldValues'],
            newValues: $diff['newValues'],
        ));
    }

    public function recordCustomerEmailConfirmed(CustomerChange $change, string $ipAddress): void
    {
        $diff = $this->changedValues(
            ['email_verified' => $change->before->emailVerifiedAt() !== null],
            ['email_verified' => $change->after->emailVerifiedAt() !== null],
        );

        $this->handler->handle(new RecordAuditEntryCommand(
            self::CUSTOMER_ACTOR_TYPE,
            $change->after->id()->value,
            self::CUSTOMER_EMAIL_CONFIRMED,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $change->after->id()->value,
            oldValues: $diff['oldValues'],
            newValues: $diff['newValues'],
        ));
    }

    public function recordCustomerLoggedOut(string $customerId, string $ipAddress): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::CUSTOMER_ACTOR_TYPE,
            $customerId,
            self::CUSTOMER_LOGGED_OUT,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $customerId,
        ));
    }

    public function recordRecoveryCodeUsed(string $customerId, string $ipAddress): void
    {
        $this->handler->handle(new RecordAuditEntryCommand(
            self::CUSTOMER_ACTOR_TYPE,
            $customerId,
            self::CUSTOMER_RECOVERY_CODE_USED,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $customerId,
        ));
    }

    public function recordCustomerDeactivated(string $adminId, string $ipAddress, CustomerChange $change): void
    {
        $diff = $this->changedValues(
            $this->statusSnapshot($change->before),
            $this->statusSnapshot($change->after),
        );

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
        $diff = $this->changedValues(
            $this->statusSnapshot($change->before),
            $this->statusSnapshot($change->after),
        );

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
        $diff = $this->changedValues(
            $this->editableSnapshot($change->before),
            $this->editableSnapshot($change->after),
        );

        $this->handler->handle(new RecordAuditEntryCommand(
            self::ACTOR_TYPE,
            $adminId,
            self::CUSTOMER_UPDATED,
            $ipAddress,
            targetType: self::TARGET_TYPE,
            targetId: $change->after->id()->value,
            oldValues: $diff['oldValues'],
            newValues: $diff['newValues'],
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

    /** @return array<string, bool> */
    private function statusSnapshot(Customer $customer): array
    {
        return [
            'active' => $customer->active(),
            'transfer' => $customer->transfer(),
            'deleted' => $customer->deletedAt() !== null,
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array{oldValues: array<string, mixed>, newValues: array<string, mixed>}
     */
    private function changedValues(array $before, array $after): array
    {
        $oldValues = [];
        $newValues = [];

        foreach ($before as $key => $value) {
            if ($value !== $after[$key]) {
                $oldValues[$key] = $value;
                $newValues[$key] = $after[$key];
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

<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ProcessKycWebhook;

use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\KycWebhookEvent;
use ValorePay\Customers\Application\Contracts\KycWebhookEventsInterface;
use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;
use ValorePay\Customers\Domain\KycVerification\KycVerification;
use ValorePay\Customers\Domain\KycVerification\KycVerificationRepositoryInterface;

final class ProcessKycWebhookHandler
{
    private const EVENT_NAME = 'kyc.status_changed';

    public function __construct(
        private readonly CustomerRepositoryInterface $customers,
        private readonly KycVerificationRepositoryInterface $verifications,
        private readonly KycWebhookEventsInterface $events,
        private readonly CustomerAuditTrailInterface $audit,
        private readonly TransactionManagerInterface $transactions,
    ) {}

    public function handle(ProcessKycWebhookCommand $command): void
    {
        $this->transactions->run(function () use ($command): void {
            $this->process($command);
        });
    }

    private function process(ProcessKycWebhookCommand $command): void
    {
        $verification = $this->verifications->findBySessionIdForUpdate($command->sessionId);

        if ($verification === null) {
            return;
        }

        if (! $this->recordEvent($verification, $command)) {
            return;
        }

        $this->verifications->save($verification->recordStatus($command->decision, $command->receivedAt));

        if (! $command->approved) {
            return;
        }

        $this->activateCustomer($verification->customerId(), $command->ipAddress);
    }

    private function recordEvent(KycVerification $verification, ProcessKycWebhookCommand $command): bool
    {
        return $this->events->record(new KycWebhookEvent(
            $verification->id()->value,
            $command->type,
            self::EVENT_NAME,
            $command->eventId,
            $command->decision->status,
        ));
    }

    private function activateCustomer(CustomerId $customerId, string $ipAddress): void
    {
        $customer = $this->customers->findByIdForUpdate($customerId);

        if ($customer === null || ! $customer->isPendingVerification()) {
            return;
        }

        $this->customers->save($customer->activate());
        $this->audit->recordCustomerActivated($customerId->value, $ipAddress);
    }
}

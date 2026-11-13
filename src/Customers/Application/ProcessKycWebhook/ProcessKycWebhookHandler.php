<?php

declare(strict_types=1);

namespace ValorePay\Customers\Application\ProcessKycWebhook;

use DateTimeImmutable;
use ValorePay\Customers\Application\Contracts\CustomerAuditTrailInterface;
use ValorePay\Customers\Application\Contracts\KycWebhookEvent;
use ValorePay\Customers\Application\Contracts\KycWebhookEventsInterface;
use ValorePay\Customers\Application\Contracts\TransactionManagerInterface;
use ValorePay\Customers\Application\PasswordLink\PasswordLink;
use ValorePay\Customers\Application\PasswordLink\PasswordLinkSender;
use ValorePay\Customers\Domain\Customer\CustomerId;
use ValorePay\Customers\Domain\Customer\CustomerRepositoryInterface;
use ValorePay\Customers\Domain\CustomerDocument\Cuit;
use ValorePay\Customers\Domain\CustomerDocument\CustomerDocumentRepositoryInterface;
use ValorePay\Customers\Domain\CustomerDocument\DocumentType;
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
        private readonly PasswordLinkSender $linkSender,
        private readonly CustomerDocumentRepositoryInterface $documents,
    ) {}

    public function handle(ProcessKycWebhookCommand $command): void
    {
        $link = $this->transactions->run(fn (): ?PasswordLink => $this->process($command));

        if ($link !== null) {
            $this->linkSender->send($link);
        }
    }

    private function process(ProcessKycWebhookCommand $command): ?PasswordLink
    {
        $verification = $this->verifications->findBySessionIdForUpdate($command->sessionId);

        if ($verification === null) {
            return null;
        }

        if (! $this->recordEvent($verification, $command)) {
            return null;
        }

        $this->verifications->save($verification->recordStatus($command->decision, $command->receivedAt));

        if (! $command->approved) {
            return null;
        }

        return $this->activateCustomer($verification->customerId(), $command->ipAddress, $command->receivedAt);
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

    private function activateCustomer(CustomerId $customerId, string $ipAddress, DateTimeImmutable $now): ?PasswordLink
    {
        $customer = $this->customers->findByIdForUpdate($customerId);

        if ($customer === null || ! $customer->isPendingVerification()) {
            return null;
        }

        $link = $this->linkSender->issue($customer->activate($now), $now);
        $this->customers->save($link->customer);
        $this->documents->addIfAbsent(
            $customerId,
            DocumentType::TaxId,
            Cuit::generate($customer->profile()->type, $customer->profile()->gender)->value,
        );
        $this->audit->recordCustomerActivated($customer, $link->customer, $ipAddress);

        return $link;
    }
}

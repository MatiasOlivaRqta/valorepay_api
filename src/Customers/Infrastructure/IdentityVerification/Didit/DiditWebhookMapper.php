<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\IdentityVerification\Didit;

use DateTimeImmutable;
use ValorePay\Customers\Application\ProcessKycWebhook\ProcessKycWebhookCommand;
use ValorePay\Customers\Domain\KycVerification\KycDecision;

final class DiditWebhookMapper
{
    private const APPROVED_STATUS = 'Approved';

    /** @param array<string, mixed> $payload */
    public function toCommand(array $payload, string $ipAddress, DateTimeImmutable $receivedAt): ?ProcessKycWebhookCommand
    {
        $eventId = $payload['event_id'] ?? null;
        $sessionId = $payload['session_id'] ?? null;
        $type = $payload['webhook_type'] ?? null;
        $status = $payload['status'] ?? null;

        if (! is_string($eventId) || ! is_string($status)) {
            return null;
        }

        if (! is_string($sessionId) || ! is_string($type)) {
            return null;
        }

        return new ProcessKycWebhookCommand(
            $eventId,
            $sessionId,
            $type,
            $this->decision($payload, $status),
            $status === self::APPROVED_STATUS,
            $receivedAt,
            $ipAddress,
        );
    }

    /** @param array<string, mixed> $payload */
    private function decision(array $payload, string $status): KycDecision
    {
        $decision = $payload['decision'] ?? null;
        $warning = is_array($decision) ? $this->firstWarning($decision) : null;
        $code = $warning['risk'] ?? null;
        $reason = $warning['short_description'] ?? null;

        return new KycDecision(
            $status,
            is_string($code) ? $code : null,
            is_string($reason) ? $reason : null,
        );
    }

    /**
     * @param  array<array-key, mixed>  $decision
     * @return array<array-key, mixed>|null
     */
    private function firstWarning(array $decision): ?array
    {
        foreach ($decision as $features) {
            if (! is_array($features)) {
                continue;
            }

            $warning = $this->warningFromFeatures($features);

            if ($warning !== null) {
                return $warning;
            }
        }

        return null;
    }

    /**
     * @param  array<array-key, mixed>  $features
     * @return array<array-key, mixed>|null
     */
    private function warningFromFeatures(array $features): ?array
    {
        foreach ($features as $feature) {
            if (! is_array($feature)) {
                continue;
            }

            $warnings = $feature['warnings'] ?? null;
            $warning = is_array($warnings) ? ($warnings[0] ?? null) : null;

            if (is_array($warning)) {
                return $warning;
            }
        }

        return null;
    }
}

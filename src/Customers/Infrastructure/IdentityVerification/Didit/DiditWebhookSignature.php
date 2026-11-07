<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\IdentityVerification\Didit;

final class DiditWebhookSignature
{
    private const TOLERANCE_IN_SECONDS = 300;

    public function __construct(private readonly string $secret) {}

    /**
     * @throws InvalidWebhookSignatureException
     */
    public function verify(string $rawBody, ?string $signature, ?string $timestamp): void
    {
        if ($signature === null || $timestamp === null || ! is_numeric($timestamp)) {
            throw new InvalidWebhookSignatureException;
        }

        if (abs(now()->getTimestamp() - (float) $timestamp) > self::TOLERANCE_IN_SECONDS) {
            throw new InvalidWebhookSignatureException;
        }

        if (! hash_equals(hash_hmac('sha256', $rawBody, $this->secret), $signature)) {
            throw new InvalidWebhookSignatureException;
        }
    }
}

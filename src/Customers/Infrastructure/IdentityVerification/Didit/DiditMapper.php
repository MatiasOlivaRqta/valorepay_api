<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\IdentityVerification\Didit;

use ValorePay\Customers\Application\Contracts\VerificationSession;
use ValorePay\Customers\Application\Exceptions\IdentityVerificationUnavailableException;

final class DiditMapper
{
    /**
     * @param  array<string, mixed>  $session
     */
    public function verificationSession(array $session): VerificationSession
    {
        $url = $session['url'] ?? null;
        $sessionId = $session['session_id'] ?? null;

        if (! is_string($url) || $url === '' || ! is_string($sessionId) || $sessionId === '') {
            throw new IdentityVerificationUnavailableException;
        }

        return new VerificationSession($sessionId, $url);
    }
}

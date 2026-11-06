<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\IdentityVerification\Didit;

use ValorePay\Customers\Application\Exceptions\IdentityVerificationUnavailableException;

final class DiditMapper
{
    /**
     * @param  array<string, mixed>  $session
     */
    public function verificationLink(array $session): string
    {
        $url = $session['url'] ?? null;

        if (! is_string($url) || $url === '') {
            throw new IdentityVerificationUnavailableException;
        }

        return $url;
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http\TwoFactor;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Access\Application\ConfirmTwoFactorLinking\TwoFactorLinked;

/** @property TwoFactorLinked $resource */
final class TwoFactorLinkedResource extends JsonResource
{
    /** @return array{token: string, expires_at: string, recovery_codes: list<string>} */
    public function toArray(Request $request): array
    {
        /** @var TwoFactorLinked $linked */
        $linked = $this->resource;

        return [
            'token' => $linked->token->token,
            'expires_at' => $linked->token->expiresAt->format(DATE_ATOM),
            'recovery_codes' => $linked->recoveryCodes,
        ];
    }
}

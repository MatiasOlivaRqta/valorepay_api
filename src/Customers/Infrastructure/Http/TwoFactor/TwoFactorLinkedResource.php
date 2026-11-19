<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\TwoFactor;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Customers\Application\ConfirmTwoFactorLinking\TwoFactorLinked;

/** @property TwoFactorLinked $resource */
final class TwoFactorLinkedResource extends JsonResource
{
    /** @return array{recovery_codes: list<string>} */
    public function toArray(Request $request): array
    {
        /** @var TwoFactorLinked $linked */
        $linked = $this->resource;

        return ['recovery_codes' => $linked->recoveryCodes];
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http\TwoFactor;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property string $resource */
final class TwoFactorQrCodeResource extends JsonResource
{
    /** @return array{qr_code: string} */
    public function toArray(Request $request): array
    {
        return [
            'qr_code' => $this->resource,
        ];
    }
}

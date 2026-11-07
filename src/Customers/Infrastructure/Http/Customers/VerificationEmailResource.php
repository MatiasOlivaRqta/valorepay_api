<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property bool $resource */
final class VerificationEmailResource extends JsonResource
{
    /** @return array{verification_link_sent: bool} */
    public function toArray(Request $request): array
    {
        return ['verification_link_sent' => (bool) $this->resource];
    }
}

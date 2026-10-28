<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $admin = $this->resource;

        return [
            'id' => $admin->id()->value,
            'name' => $admin->profile()->name,
            'email' => $admin->profile()->email->value,
        ];
    }
}

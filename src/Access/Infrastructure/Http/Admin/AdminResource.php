<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Access\Domain\Admin\Admin;

/**
 * @property Admin $resource
 */
final class AdminResource extends JsonResource
{
    /**
     * @return array<string, string>
     */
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

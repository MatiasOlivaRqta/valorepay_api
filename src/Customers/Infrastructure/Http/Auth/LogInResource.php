<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Customers\Application\LogIn\LogInResult;

final class LogInResource extends JsonResource
{
    /** @return array{two_factor_step: string} */
    public function toArray(Request $request): array
    {
        $result = $this->resource;
        assert($result instanceof LogInResult);

        return ['two_factor_step' => $result->step->value];
    }
}

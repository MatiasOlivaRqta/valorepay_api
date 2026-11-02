<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Access\Application\Auth\LogIn\LogInResult;

/** @property LogInResult $resource */
final class LogInResource extends JsonResource
{
    /** @return array{two_factor: string, token: string, expires_at: string} */
    public function toArray(Request $request): array
    {
        /** @var LogInResult $result */
        $result = $this->resource;

        return [
            'two_factor' => $result->step->value,
            'token' => $result->token->token,
            'expires_at' => $result->token->expiresAt->format(DATE_ATOM),
        ];
    }
}

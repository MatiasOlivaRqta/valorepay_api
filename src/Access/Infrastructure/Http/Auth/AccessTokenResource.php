<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Access\Application\Auth\LogIn\IssuedToken;

/** @property IssuedToken $resource */
final class AccessTokenResource extends JsonResource
{
    /** @return array{token: string, expires_at: string} */
    public function toArray(Request $request): array
    {
        /** @var IssuedToken $token */
        $token = $this->resource;

        return [
            'token' => $token->token,
            'expires_at' => $token->expiresAt->format(DATE_ATOM),
        ];
    }
}

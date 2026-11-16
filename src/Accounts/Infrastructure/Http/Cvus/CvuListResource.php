<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Http\Cvus;

use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use ValorePay\Accounts\Domain\Cvu\Cvu;

final class CvuListResource extends JsonResource
{
    public function __construct(private readonly Cvu $cvu)
    {
        parent::__construct($cvu);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->cvu->id()->value,
            'cvu' => $this->cvu->number()->value,
            'alias' => $this->cvu->alias()?->value,
            'provider' => $this->cvu->provider()->value,
            'balance' => $this->cvu->balanceInCents(),
            'active' => $this->cvu->isActive(),
            'closed_at' => $this->cvu->closedAt()?->format(DateTimeImmutable::ATOM),
            'created_at' => $this->cvu->createdAt()?->format(DateTimeImmutable::ATOM),
        ];
    }
}

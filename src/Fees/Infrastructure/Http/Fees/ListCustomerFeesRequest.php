<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Http\Fees;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\In;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeeType;

final class ListCustomerFeesRequest extends FormRequest
{
    /** @return array<string, list<string|Enum|In>> */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'cvu_id' => ['sometimes', 'uuid'],
            'type' => ['sometimes', Rule::enum(FeeType::class)],
            'method' => ['sometimes', Rule::enum(FeeMethod::class)],
            'active' => ['sometimes', Rule::in(['true', 'false'])],
        ];
    }
}

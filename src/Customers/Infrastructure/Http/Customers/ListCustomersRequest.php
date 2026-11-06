<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\In;
use ValorePay\Customers\Domain\Customer\CustomerDeletedFilter;

final class ListCustomersRequest extends FormRequest
{
    /** @return array<string, list<string|Enum|In>> */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:100', 'regex:/^.*$/su'],
            'deleted' => ['sometimes', Rule::enum(CustomerDeletedFilter::class)],
            'transfer' => ['sometimes', Rule::in(['true', 'false'])],
            'active' => ['sometimes', Rule::in(['true', 'false'])],
        ];
    }
}

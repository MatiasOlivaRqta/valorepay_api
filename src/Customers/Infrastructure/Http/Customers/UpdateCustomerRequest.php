<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Unique;
use ValorePay\Customers\Domain\Customer\CustomerType;
use ValorePay\Customers\Domain\Customer\Gender;

final class UpdateCustomerRequest extends FormRequest
{
    /** @return array<string, list<string|Enum|Unique>> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(CustomerType::class)],
            'email' => ['required', 'email', 'max:255', Rule::unique('customers', 'email')->ignore($this->route('customer'))],
            'first_name' => ['required_if:type,C', 'nullable', 'string', 'max:100'],
            'last_name' => ['required_if:type,C', 'nullable', 'string', 'max:100'],
            'dob' => ['required_if:type,C', 'nullable', 'date', 'before:today'],
            'gender' => ['required_if:type,C', 'nullable', Rule::enum(Gender::class)],
            'is_pep' => ['required_if:type,C', 'boolean'],
            'nick' => ['required_if:type,B', 'nullable', 'string', 'max:100'],
        ];
    }
}

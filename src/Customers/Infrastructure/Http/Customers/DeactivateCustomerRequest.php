<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Customers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use ValorePay\Customers\Application\DeactivateCustomer\CvuFate;

final class DeactivateCustomerRequest extends FormRequest
{
    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'cvu_fate' => ['required', Rule::enum(CvuFate::class)],
            'code' => ['required_if:cvu_fate,close', 'nullable', 'string', 'digits:6'],
        ];
    }
}

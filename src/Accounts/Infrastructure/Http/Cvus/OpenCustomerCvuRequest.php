<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Http\Cvus;

use Illuminate\Foundation\Http\FormRequest;

final class OpenCustomerCvuRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'alias' => ['nullable', 'string', 'regex:/^[a-z0-9.-]{6,20}$/'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Http\Cvus;

use Illuminate\Foundation\Http\FormRequest;

final class ListOwnCvusRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}

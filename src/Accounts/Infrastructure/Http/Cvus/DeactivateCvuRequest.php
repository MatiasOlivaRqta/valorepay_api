<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Infrastructure\Http\Cvus;

use Illuminate\Foundation\Http\FormRequest;

final class DeactivateCvuRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'digits:6'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Email;

use Illuminate\Foundation\Http\FormRequest;

final class ConfirmEmailRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Password;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class CreatePasswordRequest extends FormRequest
{
    /** @return array<string, list<string|Password>> */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', Password::min(8)->letters()->numbers()],
        ];
    }
}

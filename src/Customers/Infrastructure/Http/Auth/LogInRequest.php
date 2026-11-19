<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Auth;

use Illuminate\Foundation\Http\FormRequest;

final class LogInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:filter'],
            'password' => ['required', 'string'],
        ];
    }
}

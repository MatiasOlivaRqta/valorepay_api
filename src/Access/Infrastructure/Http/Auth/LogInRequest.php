<?php

declare(strict_types=1);

namespace ValorePay\Access\Infrastructure\Http\Auth;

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
            // Validated with PHP's FILTER_VALIDATE_EMAIL, stricter than RFC 5322 (e.g. rejects a@localhost).
            'email' => ['required', 'string', 'email:filter'],
            'password' => ['required', 'string'],
        ];
    }
}

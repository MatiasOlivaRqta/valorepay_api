<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Password;

use Illuminate\Foundation\Http\FormRequest;

final class RequestPasswordLinkRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
        ];
    }
}

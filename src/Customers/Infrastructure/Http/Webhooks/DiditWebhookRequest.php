<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\Http\Webhooks;

use Illuminate\Foundation\Http\FormRequest;

final class DiditWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'event_id' => ['required', 'uuid'],
            'session_id' => ['required', 'string'],
            'webhook_type' => ['required', 'string'],
            'status' => ['required', 'string'],
            'decision' => ['nullable', 'array'],
        ];
    }
}

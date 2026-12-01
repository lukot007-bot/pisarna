<?php

namespace App\Http\Requests;

class QuoteRequest extends InvoiceRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['due_date'], $rules['service_from'], $rules['service_to']);

        return $rules + [
            'valid_until' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'note' => ['nullable', 'string', 'max:2000'],
            'terms' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + ['valid_until' => 'veljavnost', 'note' => 'opomba', 'terms' => 'pogoji'];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InvoiceRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'service_from' => ['nullable', 'date'],
            'service_to' => ['nullable', 'date', 'after_or_equal:service_from'],
            'subject' => ['nullable', 'string', 'max:255'],
            'discount' => ['nullable', 'regex:/^\d{1,3}([.,]\d{1,2})?$/'],
            'internal_note' => ['nullable', 'string', 'max:2000'],
            'lines' => ['array', 'max:100'],
            'lines.*.price_item_id' => ['nullable', 'exists:price_items,id'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.unit' => ['required_with:lines.*.description', 'nullable', 'string', 'max:32'],
            'lines.*.unit_price' => ['required_with:lines.*.description', 'nullable', 'regex:/^\d{1,3}(\.?\d{3})*(,\d{1,2})?$|^\d+([.,]\d{1,2})?$/'],
            'lines.*.quantity' => ['required_with:lines.*.description', 'nullable', 'regex:/^\d{1,6}([.,]\d{1,3})?$/'],
            'lines.*.discount' => ['nullable', 'regex:/^\d{1,3}([.,]\d{1,2})?$/'],
            'lines.*.save_to_pricelist' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_id' => 'naročnik',
            'issue_date' => 'datum izdaje',
            'due_date' => 'rok plačila',
            'service_from' => 'opravljena storitev od',
            'service_to' => 'opravljena storitev do',
            'subject' => 'zadeva',
            'discount' => 'popust',
            'lines.*.description' => 'storitev',
            'lines.*.unit' => 'enota',
            'lines.*.unit_price' => 'cena',
            'lines.*.quantity' => 'količina',
            'lines.*.discount' => 'popust vrstice',
        ];
    }
}

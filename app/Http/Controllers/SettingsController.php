<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Services\Invoicing\NumberAllocator;
use App\Settings\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function edit(Settings $settings, NumberAllocator $numbers)
    {
        return view('settings.edit', [
            'values' => $settings->all(),
            'labels' => Settings::labels(),
            'startLocked' => $numbers->startNumberLocked(),
            'hasSignature' => $settings->hasSignature(),
        ]);
    }

    public function update(Request $request, Settings $settings, NumberAllocator $numbers)
    {
        $rules = [
            'company_name' => ['required', 'string', 'max:255'],
            'company_address' => ['required', 'string', 'max:255'],
            'company_postal_code' => ['required', 'string', 'max:16'],
            'company_city' => ['required', 'string', 'max:255'],
            'company_tax_number' => ['required', 'digits:8'],
            'company_registration_number' => ['required', 'string', 'max:16'],
            'company_phone' => ['nullable', 'string', 'max:64'],
            'company_email' => ['required', 'email'],
            'iban' => ['required', 'regex:/^[A-Z]{2}\d{2}[A-Z0-9 ]{11,40}$/i'],
            'bic' => ['required', 'regex:/^[A-Z0-9]{8}([A-Z0-9]{3})?$/i'],
            'bank_name' => ['required', 'string', 'max:255'],
            'qr_recipient_name' => ['required', 'string', 'max:33'],
            'qr_purpose_code' => ['required', 'regex:/^[A-Z]{4}$/'],
            'invoice_place' => ['required', 'string', 'max:64'],
            'payment_days' => ['required', 'integer', 'min:0', 'max:365'],
            'payment_text' => ['required', 'string', 'max:1000'],
            'vat_note' => ['required', 'string', 'max:500'],
            'vat_statement' => ['nullable', 'string', 'max:500'],
            'no_stamp_text' => ['nullable', 'string', 'max:255'],
            'pdf_filename_pattern' => ['required', 'string', 'max:120'],
            'quote_valid_days' => ['required', 'integer', 'min:1', 'max:365'],
            'quote_filename_pattern' => ['required', 'string', 'max:120'],
            'quote_terms' => ['nullable', 'string', 'max:5000'],
            'vat_threshold' => ['required', 'integer', 'min:0', 'max:10000000'],
            'vat_threshold_year' => ['required', 'integer', 'min:0', 'max:10000000'],
            'flat_rate_limit' => ['required', 'integer', 'min:0', 'max:10000000'],
        ];
        if (! $numbers->startNumberLocked()) {
            $rules['invoice_start_year'] = ['required', 'integer', 'min:2020', 'max:2100'];
            $rules['invoice_start_seq'] = ['required', 'integer', 'min:1', 'max:99999'];
        }

        $data = $request->validate($rules, [], Settings::labels());

        if (! $this->ibanChecksumValid($data['iban'])) {
            return back()->withInput()->withErrors(['iban' => 'IBAN ni veljaven (kontrolni števki se ne ujemata).']);
        }

        foreach (['payment_days', 'invoice_start_year', 'invoice_start_seq', 'quote_valid_days', 'vat_threshold', 'vat_threshold_year', 'flat_rate_limit'] as $intKey) {
            if (isset($data[$intKey])) {
                $data[$intKey] = (int) $data[$intKey];
            }
        }
        $data['bic'] = strtoupper($data['bic']);

        $changes = $settings->update($data);

        return redirect()->route('settings.edit')->with('status', $changes ? 'Nastavitve so shranjene.' : 'Ni sprememb.');
    }

    public function uploadSignature(Request $request)
    {
        $request->validate(['signature' => ['required', 'image', 'mimes:png', 'max:2048', 'dimensions:max_width=3000,max_height=1500']],
            [], ['signature' => 'podpis']);

        Storage::disk('local')->putFileAs('settings', $request->file('signature'), 'signature.png');
        AuditLog::record('settings.updated', null, 'Nova slika podpisa');

        return back()->with('status', 'Podpis je naložen.');
    }

    public function signature()
    {
        abort_unless(Storage::disk('local')->exists(Settings::SIGNATURE_PATH), 404);

        return Storage::disk('local')->response(Settings::SIGNATURE_PATH, 'podpis.png', ['Cache-Control' => 'no-store, private']);
    }

    private function ibanChecksumValid(string $iban): bool
    {
        $iban = strtoupper(str_replace(' ', '', $iban));
        $rearranged = substr($iban, 4).substr($iban, 0, 4);
        $numeric = preg_replace_callback('/[A-Z]/', fn ($m) => (string) (ord($m[0]) - 55), $rearranged);

        $remainder = 0;
        foreach (str_split($numeric, 7) as $chunk) {
            $remainder = (int) (($remainder.$chunk) % 97);
        }

        return $remainder === 1;
    }
}

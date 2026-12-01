<?php

namespace App\Http\Controllers;

use App\Models\QrTest;
use App\Services\Payments\UpnQr;
use App\Settings\Settings;
use App\Support\RfReference;
use Illuminate\Http\Request;

/**
 * Testna stran: UPN QR za 1,00 € na lastni TRR, za preizkus z bančnimi aplikacijami.
 */
class QrTestController extends Controller
{
    public function index(Settings $settings)
    {
        return view('qr-test.index', [
            'qr' => $this->qr($settings),
            'tests' => QrTest::latest('tested_on')->latest('id')->get(),
        ]);
    }

    public function image(Settings $settings)
    {
        return response($this->qr($settings)->png(8), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'bank' => ['required', 'string', 'max:255'],
            'tested_on' => ['required', 'date'],
            'success' => ['required', 'boolean'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], ['bank' => 'banka', 'tested_on' => 'datum']);

        QrTest::create($data);

        return back()->with('status', 'Rezultat je zapisan.');
    }

    private function qr(Settings $settings): UpnQr
    {
        return new UpnQr(
            recipientIban: $settings->get('iban'),
            recipientName: $settings->get('qr_recipient_name'),
            recipientStreet: $settings->get('company_address'),
            recipientCity: $settings->companyPost(),
            amountCents: 100,
            reference: RfReference::make('TEST'.now()->format('Ymd')),
            purpose: 'Test UPN QR Pisarna',
            purposeCode: $settings->get('qr_purpose_code'),
            dueDate: today()->addDays(7),
        );
    }
}

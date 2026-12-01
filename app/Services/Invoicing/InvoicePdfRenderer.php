<?php

namespace App\Services\Invoicing;

use App\Models\Invoice;
use App\Services\Payments\UpnQr;
use App\Settings\Settings;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoicePdfRenderer
{
    public function __construct(private Settings $settings) {}

    /** PDF računa (bajti). Za izdan račun se kliče samo enkrat, ob izdaji. */
    public function invoice(Invoice $invoice, bool $preview = false): string
    {
        $invoice->loadMissing('lines', 'customer');

        return $this->render('pdf.invoice', [
            'invoice' => $invoice,
            'issuer' => $invoice->issuer_snapshot ?? $this->settings->issuerSnapshot(),
            'customer' => $invoice->customerData(),
            'qr' => $this->qrFor($invoice),
            'preview' => $preview,
        ]);
    }

    /** Obvestilo o stornu računa. */
    public function cancelNotice(Invoice $invoice): string
    {
        return $this->render('pdf.cancel-notice', [
            'invoice' => $invoice,
            'issuer' => $invoice->issuer_snapshot ?? $this->settings->issuerSnapshot(),
            'customer' => $invoice->customerData(),
        ]);
    }

    public function qrFor(Invoice $invoice): ?string
    {
        if ($invoice->total_cents <= 0) {
            return null;
        }

        $issuer = $invoice->issuer_snapshot ?? $this->settings->issuerSnapshot();

        return (new UpnQr(
            recipientIban: $issuer['iban'],
            recipientName: $issuer['qr_recipient_name'],
            recipientStreet: $issuer['company_address'],
            recipientCity: trim($issuer['company_postal_code'].' '.$issuer['company_city']),
            amountCents: $invoice->total_cents,
            reference: $invoice->rf_reference ?? 'SI99',
            purpose: $invoice->number ? 'Račun '.$invoice->number : 'Račun (osnutek)',
            purposeCode: $invoice->purpose_code ?? (string) $this->settings->get('qr_purpose_code'),
            dueDate: $invoice->due_date,
        ))->pngDataUri(5);
    }

    private function render(string $view, array $data): string
    {
        $data['signature'] = $this->settings->signatureDataUri();

        return Pdf::loadView($view, $data)
            ->setPaper('a4')
            ->setOption(['dpi' => 150, 'defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true])
            ->output();
    }
}

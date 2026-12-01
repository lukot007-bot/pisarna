<?php

namespace App\Services\Invoicing;

use App\Enums\InvoiceStatus;
use App\Exceptions\InvoiceRuleException;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Settings\Settings;
use App\Support\RfReference;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Izda osnutek: dodeli številko, zamrzne naročnika in izdajatelja, izdela in shrani PDF.
 * Vse v eni transakciji – če karkoli spodleti, ni porabljene številke in ni datoteke.
 */
class InvoiceIssuer
{
    public function __construct(
        private NumberAllocator $numbers,
        private InvoicePdfRenderer $renderer,
        private Settings $settings,
    ) {}

    public function issue(Invoice $invoice): Invoice
    {
        $writtenPath = null;

        try {
            return DB::transaction(function () use ($invoice, &$writtenPath) {
                /** @var Invoice $invoice */
                $invoice = Invoice::query()->with('lines', 'customer')->lockForUpdate()->findOrFail($invoice->id);

                $this->validate($invoice);

                $year = (int) $invoice->issue_date->format('Y');
                $number = $this->numbers->next($year);

                $invoice->forceFill([
                    'year' => $number['year'],
                    'seq' => $number['seq'],
                    'number' => $number['number'],
                    'customer_snapshot' => $invoice->customer->snapshot(),
                    'issuer_snapshot' => $this->settings->issuerSnapshot(),
                    'place' => $invoice->place ?: $this->settings->get('invoice_place'),
                    'rf_reference' => RfReference::forInvoice($number['year'], $number['seq']),
                    'purpose_code' => $this->settings->get('qr_purpose_code'),
                ]);

                $pdf = $this->renderer->invoice($invoice);
                $path = sprintf('invoices/%d/%s', $year, $invoice->pdfFileName());
                if (Storage::disk('local')->exists($path)) {
                    throw new InvoiceRuleException("Datoteka {$path} že obstaja.");
                }
                Storage::disk('local')->put($path, $pdf);
                $writtenPath = $path;

                $invoice->forceFill([
                    'status' => InvoiceStatus::Issued,
                    'pdf_path' => $path,
                    'pdf_sha256' => hash('sha256', $pdf),
                    'issued_at' => now(),
                ])->save();

                AuditLog::record('invoice.issued', $invoice, "Račun {$invoice->number}, {$invoice->customerName()}", [
                    'number' => $invoice->number,
                    'total_cents' => $invoice->total_cents,
                    'sha256' => $invoice->pdf_sha256,
                ]);

                return $invoice;
            });
        } catch (Throwable $e) {
            if ($writtenPath) {
                Storage::disk('local')->delete($writtenPath);
            }
            throw $e;
        }
    }

    /** Preveri, ali je osnutek pripravljen za izdajo. Vrne seznam težav. */
    public function problems(Invoice $invoice): array
    {
        $problems = [];
        $invoice->loadMissing('lines', 'customer');

        if (! $invoice->isDraft()) {
            $problems[] = 'Račun ni osnutek.';
        }
        if (! $invoice->customer) {
            $problems[] = 'Ni izbranega naročnika.';
        } elseif (! $invoice->customer->address || ! $invoice->customer->city) {
            $problems[] = 'Naročnik nima naslova.';
        }
        if ($invoice->lines->isEmpty()) {
            $problems[] = 'Račun nima vrstic.';
        }
        if ($invoice->total_cents <= 0) {
            $problems[] = 'Končni znesek mora biti večji od 0.';
        }
        if (! $invoice->issue_date) {
            $problems[] = 'Manjka datum izdaje.';
        }
        if (! $invoice->due_date) {
            $problems[] = 'Manjka rok plačila.';
        } elseif ($invoice->issue_date && $invoice->due_date->lt($invoice->issue_date)) {
            $problems[] = 'Rok plačila je pred datumom izdaje.';
        }
        if (! $invoice->service_from) {
            $problems[] = 'Manjka datum opravljene storitve.';
        }
        if ($invoice->issue_date && $invoice->issue_date->gt(today())) {
            $problems[] = 'Datum izdaje ne sme biti v prihodnosti.';
        }

        if ($invoice->issue_date) {
            $last = Invoice::query()
                ->where('year', (int) $invoice->issue_date->format('Y'))
                ->whereNotNull('number')
                ->orderByDesc('seq')
                ->first();
            if ($last && $last->issue_date->gt($invoice->issue_date)) {
                $problems[] = "Datum izdaje je pred datumom zadnjega izdanega računa ({$last->number}, {$last->issue_date->format('j.n.Y')}). Številke morajo slediti datumom.";
            }
        }

        return $problems;
    }

    private function validate(Invoice $invoice): void
    {
        $problems = $this->problems($invoice);
        if ($problems) {
            throw new InvoiceRuleException(implode(' ', $problems));
        }
    }
}

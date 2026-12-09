<?php

namespace App\Services\Quotes;

use App\Enums\InvoiceSource;
use App\Enums\QuoteStatus;
use App\Exceptions\InvoiceRuleException;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Quote;
use App\Services\Invoicing\DraftWriter;
use App\Services\Invoicing\LineBuilder;
use App\Services\PriceList\PriceListLinker;
use App\Settings\Settings;
use App\Support\Money;
use App\Support\Quantity;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class QuoteService
{
    public function __construct(private Settings $settings, private DraftWriter $drafts) {}

    public function save(?Quote $quote, array $data): Quote
    {
        if ($quote && ! $quote->isEditable()) {
            throw new InvoiceRuleException('Sprejete, zavrnjene ali v račun pretvorjene ponudbe ni mogoče urejati.');
        }

        return DB::transaction(function () use ($quote, $data) {
            $issueDate = Carbon::parse($data['issue_date']);
            $built = LineBuilder::build(PriceListLinker::attach($data['lines'] ?? []), $data['discount'] ?? 0);

            if (! $quote) {
                $year = (int) $issueDate->format('Y');
                $seq = (int) Quote::where('year', $year)->max('seq') + 1;
                $quote = new Quote([
                    'year' => $year,
                    'seq' => $seq,
                    'number' => sprintf('P-%d-%03d', $year, $seq),
                    'status' => QuoteStatus::Draft,
                ]);
            }

            Customer::findOrFail($data['customer_id']);
            $quote->fill([
                'customer_id' => $data['customer_id'],
                'issue_date' => $issueDate,
                'valid_until' => ! empty($data['valid_until'])
                    ? Carbon::parse($data['valid_until'])
                    : $issueDate->copy()->addDays($this->settings->int('quote_valid_days')),
                'subject' => $data['subject'] ?? null,
                'discount_bp' => $built['discount_bp'],
                'subtotal_cents' => $built['totals']['subtotal'],
                'discount_cents' => $built['totals']['discount'],
                'total_cents' => $built['totals']['total'],
                'note' => $data['note'] ?? null,
                'terms' => array_key_exists('terms', $data) ? $data['terms'] : $this->settings->get('quote_terms'),
                'internal_note' => $data['internal_note'] ?? null,
            ]);
            $quote->save();

            $quote->lines()->delete();
            foreach ($built['lines'] as $line) {
                $quote->lines()->create($line);
            }

            return $quote->load('lines');
        });
    }

    public function setStatus(Quote $quote, QuoteStatus $status): Quote
    {
        if ($quote->invoice_id) {
            throw new InvoiceRuleException('Ponudba je že pretvorjena v račun.');
        }
        if ($status !== QuoteStatus::Draft && $quote->lines()->count() === 0) {
            throw new InvoiceRuleException('Ponudba nima vrstic.');
        }

        $quote->forceFill([
            'status' => $status,
            'sent_at' => $status === QuoteStatus::Sent ? ($quote->sent_at ?? now()) : $quote->sent_at,
            'decided_at' => in_array($status, [QuoteStatus::Accepted, QuoteStatus::Rejected], true) ? now() : null,
        ])->save();

        AuditLog::record('quote.status', $quote, "Ponudba {$quote->number}: {$status->label()}");

        return $quote;
    }

    /** Osnutek računa iz ponudbe (ponudba se označi kot sprejeta). */
    public function convertToInvoice(Quote $quote): Invoice
    {
        if ($quote->invoice_id) {
            throw new InvoiceRuleException('Ponudba je že pretvorjena v račun.');
        }
        if ($quote->status === QuoteStatus::Rejected) {
            throw new InvoiceRuleException('Zavrnjene ponudbe ni mogoče pretvoriti v račun.');
        }
        if ($quote->lines()->count() === 0) {
            throw new InvoiceRuleException('Ponudba nima vrstic.');
        }

        return DB::transaction(function () use ($quote) {
            $invoice = $this->drafts->save(null, [
                'customer_id' => $quote->customer_id,
                'issue_date' => today()->toDateString(),
                'service_from' => today()->toDateString(),
                'subject' => $quote->subject,
                'discount' => $quote->discount_bp ? number_format($quote->discount_bp / 100, 2, ',', '') : '',
                'internal_note' => "Iz ponudbe {$quote->number}",
                'lines' => $quote->lines->map(fn ($l) => [
                    'price_item_id' => $l->price_item_id,
                    'description' => $l->description,
                    'unit' => $l->unit,
                    'unit_price' => Money::format($l->unit_price_cents, false),
                    'quantity' => Quantity::format($l->quantity_milli),
                    'discount' => $l->discount_bp ? number_format($l->discount_bp / 100, 2, ',', '') : '',
                ])->all(),
            ]);
            $invoice->forceFill(['source' => InvoiceSource::Quote, 'source_id' => $quote->id])->save();

            $quote->forceFill(['status' => QuoteStatus::Accepted, 'decided_at' => $quote->decided_at ?? now(), 'invoice_id' => $invoice->id])->save();
            AuditLog::record('quote.converted', $quote, "Ponudba {$quote->number} → osnutek računa");

            return $invoice;
        });
    }

    public function duplicate(Quote $quote): Quote
    {
        return $this->save(null, [
            'customer_id' => $quote->customer_id,
            'issue_date' => today()->toDateString(),
            'subject' => $quote->subject,
            'discount' => $quote->discount_bp ? number_format($quote->discount_bp / 100, 2, ',', '') : '',
            'note' => $quote->note,
            'terms' => $quote->terms,
            'lines' => LineBuilder::toForm($quote->lines),
        ]);
    }

    public function pdf(Quote $quote): string
    {
        $quote->loadMissing('lines', 'customer');

        return Pdf::loadView('pdf.quote', [
            'quote' => $quote,
            'issuer' => $this->settings->issuerSnapshot(),
            'customer' => $quote->customer->snapshot(),
            'signature' => $this->settings->signatureDataUri(),
        ])->setPaper('a4')
            ->setOption(['dpi' => 150, 'defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false, 'isFontSubsettingEnabled' => true])
            ->output();
    }
}

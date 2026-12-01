<?php

namespace App\Services\Invoicing;

use App\Enums\InvoiceStatus;
use App\Exceptions\InvoiceRuleException;
use App\Models\AuditLog;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InvoiceCanceller
{
    public function __construct(private InvoicePdfRenderer $renderer) {}

    public function cancel(Invoice $invoice, string $reason, bool $withNotice = true): Invoice
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 5) {
            throw new InvoiceRuleException('Razlog storna je obvezen (vsaj 5 znakov).');
        }
        if ($invoice->status !== InvoiceStatus::Issued) {
            throw new InvoiceRuleException('Stornirati je mogoče samo izdan (neplačan) račun.');
        }

        return DB::transaction(function () use ($invoice, $reason, $withNotice) {
            $invoice->forceFill([
                'status' => InvoiceStatus::Cancelled,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            if ($withNotice) {
                $path = sprintf('invoices/%d/Storno_%s.pdf', $invoice->year, str_replace('/', '-', $invoice->number));
                Storage::disk('local')->put($path, $this->renderer->cancelNotice($invoice));
                $invoice->cancel_notice_path = $path;
            }

            $invoice->save();

            AuditLog::record('invoice.cancelled', $invoice, "Storno {$invoice->number}: {$reason}", ['reason' => $reason]);

            return $invoice;
        });
    }

    /** Nov osnutek z istimi podatki in vrsticami (za popravljen račun po stornu). */
    public function duplicateAsDraft(Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($invoice) {
            $draft = Invoice::create([
                'status' => InvoiceStatus::Draft,
                'customer_id' => $invoice->customer_id,
                'issue_date' => today(),
                'due_date' => $invoice->due_date && $invoice->due_date->gte(today()) ? $invoice->due_date : null,
                'service_from' => $invoice->service_from,
                'service_to' => $invoice->service_to,
                'subject' => $invoice->subject,
                'discount_bp' => $invoice->discount_bp,
                'subtotal_cents' => $invoice->subtotal_cents,
                'discount_cents' => $invoice->discount_cents,
                'total_cents' => $invoice->total_cents,
                'replaces_invoice_id' => $invoice->status === InvoiceStatus::Cancelled ? $invoice->id : null,
                'source' => $invoice->source,
                'source_id' => $invoice->source_id,
            ]);

            foreach ($invoice->lines as $line) {
                $draft->lines()->create($line->only(['position', 'price_item_id', 'description', 'unit',
                    'unit_price_cents', 'quantity_milli', 'discount_bp', 'amount_cents']));
            }

            return $draft;
        });
    }
}

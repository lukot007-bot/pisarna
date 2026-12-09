<?php

namespace App\Services\Invoicing;

use App\Enums\InvoiceStatus;
use App\Exceptions\InvoiceLockedException;
use App\Models\Customer;
use App\Models\Invoice;
use App\Services\PriceList\PriceListLinker;
use App\Settings\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Shrani osnutek iz obrazca: glava + vrstice. Zneske vedno izračuna strežnik.
 */
class DraftWriter
{
    public function __construct(private Settings $settings) {}

    /**
     * @param  array  $data  validirani podatki obrazca
     */
    public function save(?Invoice $invoice, array $data): Invoice
    {
        if ($invoice && ! $invoice->isDraft()) {
            throw new InvoiceLockedException('Urejati je mogoče samo osnutek.');
        }

        return DB::transaction(function () use ($invoice, $data) {
            $invoice ??= new Invoice(['status' => InvoiceStatus::Draft]);

            $customer = Customer::findOrFail($data['customer_id']);
            $issueDate = Carbon::parse($data['issue_date']);
            $dueDate = ! empty($data['due_date'])
                ? Carbon::parse($data['due_date'])
                : $issueDate->copy()->addDays($customer->payment_days ?? $this->settings->int('payment_days'));

            $built = LineBuilder::build(PriceListLinker::attach($data['lines'] ?? []), $data['discount'] ?? 0);
            $lines = $built['lines'];
            $discountBp = $built['discount_bp'];
            $totals = $built['totals'];

            $invoice->fill([
                'customer_id' => $customer->id,
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'service_from' => $data['service_from'] ?? null ?: null,
                'service_to' => $data['service_to'] ?? null ?: null,
                'subject' => $data['subject'] ?? null,
                'discount_bp' => $discountBp,
                'subtotal_cents' => $totals['subtotal'],
                'discount_cents' => $totals['discount'],
                'total_cents' => $totals['total'],
                'internal_note' => $data['internal_note'] ?? null,
            ]);
            $invoice->save();

            $invoice->lines()->delete();
            foreach ($lines as $line) {
                $invoice->lines()->create($line);
            }

            return $invoice->load('lines');
        });
    }
}

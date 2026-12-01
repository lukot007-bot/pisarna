<?php

namespace App\Services\Invoicing;

use App\Enums\InvoiceStatus;
use App\Exceptions\InvoiceLockedException;
use App\Models\Customer;
use App\Models\Invoice;
use App\Settings\Settings;
use App\Support\Money;
use App\Support\Quantity;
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

            $lines = [];
            foreach (array_values($data['lines'] ?? []) as $i => $line) {
                if (trim((string) ($line['description'] ?? '')) === '') {
                    continue;
                }
                $price = Money::parse((string) $line['unit_price']);
                $qty = Quantity::parse((string) $line['quantity']);
                $disc = TotalsCalculator::parsePercent($line['discount'] ?? 0);
                $lines[] = [
                    'position' => $i,
                    'price_item_id' => $line['price_item_id'] ?? null ?: null,
                    'description' => trim($line['description']),
                    'unit' => trim((string) $line['unit']),
                    'unit_price_cents' => $price,
                    'quantity_milli' => $qty,
                    'discount_bp' => $disc,
                    'amount_cents' => TotalsCalculator::lineAmount($price, $qty, $disc),
                ];
            }

            $discountBp = TotalsCalculator::parsePercent($data['discount'] ?? 0);
            $totals = TotalsCalculator::totals(array_column($lines, 'amount_cents'), $discountBp);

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

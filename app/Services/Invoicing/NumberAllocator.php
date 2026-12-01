<?php

namespace App\Services\Invoicing;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Settings\Settings;

/**
 * Dodeli naslednjo zaporedno številko v letu. Klicati znotraj transakcije baze;
 * enoličen indeks (year, seq) dodatno preprečuje podvojitve.
 */
class NumberAllocator
{
    public function __construct(private Settings $settings) {}

    /** @return array{year:int, seq:int, number:string} */
    public function next(int $year): array
    {
        $max = Invoice::query()->where('year', $year)->max('seq');

        if ($max !== null) {
            $seq = (int) $max + 1;
        } elseif ($year === $this->settings->int('invoice_start_year')) {
            $seq = max(1, $this->settings->int('invoice_start_seq'));
        } else {
            $seq = 1;
        }

        return ['year' => $year, 'seq' => $seq, 'number' => $seq.'/'.$year];
    }

    /** Ali je bil v letu začetne številke že izdan kakšen račun (takrat je začetna številka zaklenjena). */
    public function startNumberLocked(): bool
    {
        return Invoice::query()
            ->where('year', $this->settings->int('invoice_start_year'))
            ->where('status', '!=', InvoiceStatus::Draft)
            ->exists();
    }
}

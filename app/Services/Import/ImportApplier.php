<?php

namespace App\Services\Import;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\PriceItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Zapiše potrjen uvoz. Idempotentno: obstoječih naročnikov in postavk ne podvoji.
 */
class ImportApplier
{
    /**
     * @param  array  $parsed  rezultat ExcelWorkbookParser::parse()
     * @param  array  $choices  odločitve iz obrazca: customers[i][action], price_items[i][action|name|unit]
     * @return array{customers:int, price_items:int}
     */
    public function apply(array $parsed, array $choices): array
    {
        $customers = [];
        foreach ($parsed['customers'] as $i => $row) {
            $action = $choices['customers'][$i]['action'] ?? $row['action'];
            if ($action !== 'import') {
                continue;
            }
            $vat = array_key_exists('is_vat_payer', $choices['customers'][$i] ?? [])
                ? (bool) $choices['customers'][$i]['is_vat_payer']
                : $row['is_vat_payer'];
            $customers[] = array_merge(
                array_intersect_key($row, array_flip(['name', 'address', 'postal_code', 'city', 'tax_number'])),
                ['is_vat_payer' => $vat, 'country' => 'SI'],
            );
        }

        $items = [];
        $errors = [];
        $keys = PriceItem::all()->mapWithKeys(fn ($p) => [mb_strtolower($p->name).'|'.$p->unit => 'cenik'])->all();
        foreach ($parsed['price_items'] as $i => $row) {
            $choice = $choices['price_items'][$i] ?? [];
            $action = $choice['action'] ?? $row['action'];
            if ($action === 'skip') {
                continue;
            }
            $name = ExcelWorkbookParser::clean((string) ($choice['name'] ?? $row['name']));
            $unit = mb_strtolower(ExcelWorkbookParser::clean((string) ($choice['unit'] ?? $row['unit'])));
            if ($name === '' || $unit === '') {
                $errors["price_items.$i.name"] = 'Vrstica '.($row['row'] ?? 'predlog').': ime in enota sta obvezna.';

                continue;
            }
            $key = mb_strtolower($name).'|'.$unit;
            if (isset($keys[$key])) {
                $where = $keys[$key] === 'cenik' ? 'že v ceniku' : 'tudi vrstica '.$keys[$key];
                $errors["price_items.$i.name"] = "»{$name}« ({$unit}) se ponovi ({$where}). Preimenuj ali izpusti.";

                continue;
            }
            $keys[$key] = $row['row'] ?? 'predlog';
            $items[] = ['name' => $name, 'unit' => $unit, 'price_cents' => $row['price_cents'], 'active' => $action === 'active'];
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($customers, $items) {
            $createdCustomers = 0;
            foreach ($customers as $data) {
                $exists = Customer::query()
                    ->when($data['tax_number'], fn ($q) => $q->where('tax_number', $data['tax_number']),
                        fn ($q) => $q->where('name', $data['name']))
                    ->exists();
                if (! $exists) {
                    Customer::create($data);
                    $createdCustomers++;
                }
            }

            foreach ($items as $data) {
                PriceItem::create($data);
            }

            if ($createdCustomers) {
                AuditLog::record('import.customers', null, "Uvoženih naročnikov: {$createdCustomers}");
            }
            if ($items) {
                AuditLog::record('import.price_items', null, 'Uvoženih postavk: '.count($items));
            }

            return ['customers' => $createdCustomers, 'price_items' => count($items)];
        });
    }
}

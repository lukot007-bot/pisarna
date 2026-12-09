<?php

namespace App\Services\PriceList;

use App\Models\PriceItem;
use App\Support\Money;

/**
 * Vrstice računa ali ponudbe z oznako »Dodaj v cenik« shrani kot postavke cenika in jih poveže.
 * Obstoječe postavke (isto ime in enota) ne podvoji – samo jo poveže in po potrebi spet aktivira.
 */
final class PriceListLinker
{
    /** @return array<int, array> vrstice z dopolnjenim price_item_id */
    public static function attach(array $rawLines): array
    {
        foreach ($rawLines as $i => $line) {
            $name = trim((string) ($line['description'] ?? ''));
            if ($name === '' || empty($line['save_to_pricelist']) || ! empty($line['price_item_id'])) {
                continue;
            }
            $unit = mb_strtolower(trim((string) ($line['unit'] ?? 'kos'))) ?: 'kos';

            $item = PriceItem::query()->where('name', $name)->where('unit', $unit)->first();
            if ($item) {
                if (! $item->active) {
                    $item->update(['active' => true]);
                }
            } else {
                $price = trim((string) ($line['unit_price'] ?? ''));
                $item = PriceItem::create([
                    'name' => $name,
                    'unit' => $unit,
                    'price_cents' => $price === '' ? null : Money::parse($price),
                    'active' => true,
                ]);
            }
            $rawLines[$i]['price_item_id'] = $item->id;
        }

        return $rawLines;
    }
}

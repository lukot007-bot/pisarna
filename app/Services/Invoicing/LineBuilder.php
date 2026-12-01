<?php

namespace App\Services\Invoicing;

use App\Support\Money;
use App\Support\Quantity;

/**
 * Vrstice iz obrazca (račun ali ponudba) → zneski v centih. Zneske vedno izračuna strežnik.
 */
final class LineBuilder
{
    /**
     * @return array{lines: array<int, array>, discount_bp: int, totals: array{subtotal:int, discount:int, total:int}}
     */
    public static function build(array $rawLines, mixed $discount): array
    {
        $lines = [];
        foreach (array_values($rawLines) as $i => $line) {
            if (trim((string) ($line['description'] ?? '')) === '') {
                continue;
            }
            $price = Money::parse((string) $line['unit_price']);
            $qty = Quantity::parse((string) $line['quantity']);
            $disc = TotalsCalculator::parsePercent($line['discount'] ?? 0);
            $lines[] = [
                'position' => $i,
                'price_item_id' => ($line['price_item_id'] ?? null) ?: null,
                'description' => trim($line['description']),
                'unit' => trim((string) $line['unit']),
                'unit_price_cents' => $price,
                'quantity_milli' => $qty,
                'discount_bp' => $disc,
                'amount_cents' => TotalsCalculator::lineAmount($price, $qty, $disc),
            ];
        }

        $discountBp = TotalsCalculator::parsePercent($discount ?? 0);

        return [
            'lines' => $lines,
            'discount_bp' => $discountBp,
            'totals' => TotalsCalculator::totals(array_column($lines, 'amount_cents'), $discountBp),
        ];
    }

    /** Vrstice modela → vrednosti obrazca. */
    public static function toForm(iterable $lines): array
    {
        $out = [];
        foreach ($lines as $l) {
            $out[] = [
                'price_item_id' => $l->price_item_id,
                'description' => $l->description,
                'unit' => $l->unit,
                'unit_price' => Money::format($l->unit_price_cents, false),
                'quantity' => Quantity::format($l->quantity_milli),
                'discount' => $l->discount_bp ? rtrim(rtrim(number_format($l->discount_bp / 100, 2, ',', ''), '0'), ',') : '',
            ];
        }

        return $out;
    }
}

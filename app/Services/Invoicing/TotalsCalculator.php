<?php

namespace App\Services\Invoicing;

/**
 * Izračun zneskov v celih centih (zaokroževanje polovice navzgor, stran od nič).
 */
final class TotalsCalculator
{
    /** cena (cent) × količina (tisočinke) × (1 − popust v bazisnih točkah) */
    public static function lineAmount(int $unitPriceCents, int $quantityMilli, int $discountBp = 0): int
    {
        return self::divRound($unitPriceCents * $quantityMilli * (10000 - $discountBp), 1000 * 10000);
    }

    /**
     * @param  int[]  $lineAmounts
     * @return array{subtotal:int, discount:int, total:int}
     */
    public static function totals(array $lineAmounts, int $discountBp = 0): array
    {
        $subtotal = array_sum($lineAmounts);
        $discount = self::divRound($subtotal * $discountBp, 10000);

        return ['subtotal' => $subtotal, 'discount' => $discount, 'total' => $subtotal - $discount];
    }

    public static function divRound(int $numerator, int $denominator): int
    {
        $sign = (($numerator < 0) !== ($denominator < 0)) ? -1 : 1;
        $n = abs($numerator);
        $d = abs($denominator);

        return $sign * intdiv(2 * $n + $d, 2 * $d);
    }

    /** "10" → 1000, "12,5" → 1250 bazisnih točk */
    public static function parsePercent(string|int|float|null $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }
        $bp = (int) round(((float) str_replace(',', '.', (string) $value)) * 100);

        return max(0, min(10000, $bp));
    }

    public static function formatPercent(int $bp): string
    {
        return rtrim(rtrim(number_format($bp / 100, 2, ',', ''), '0'), ',').' %';
    }
}

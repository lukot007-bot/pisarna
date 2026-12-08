<?php

use App\Support\Money;
use App\Support\Quantity;

if (! function_exists('money')) {
    function money(?int $cents, bool $symbol = true): string
    {
        return $cents === null ? '' : Money::format($cents, $symbol);
    }
}

if (! function_exists('qty')) {
    function qty(int $milli): string
    {
        return Quantity::format($milli);
    }
}

if (! function_exists('d')) {
    /** Datum v slovenski obliki 15.11.2026 (brez vodilnih ničel, kot v dosedanjih dokumentih). */
    function d(?DateTimeInterface $date, string $format = 'j.n.Y'): string
    {
        return $date ? $date->format($format) : '';
    }
}

if (! function_exists('pct')) {
    function pct(int $bp): string
    {
        return rtrim(rtrim(number_format($bp / 100, 2, ',', ''), '0'), ',').' %';
    }
}

if (! function_exists('plural')) {
    /**
     * Število s slovensko obliko: plural(1, 'dogodek', 'dogodka', 'dogodki', 'dogodkov') → "1 dogodek",
     * 2 → "2 dogodka", 3–4 → "3 dogodki", sicer "5 dogodkov" (po zadnjih dveh števkah).
     */
    function plural(int $n, string $one, string $two, string $few, string $many): string
    {
        $word = match (abs($n) % 100) {
            1 => $one,
            2 => $two,
            3, 4 => $few,
            default => $many,
        };

        return $n.' '.$word;
    }
}

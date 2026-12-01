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

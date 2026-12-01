<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Denar je v aplikaciji vedno celo število centov (EUR).
 */
final class Money
{
    /** 234000 → "2.340,00 €" */
    public static function format(int $cents, bool $withSymbol = true): string
    {
        $negative = $cents < 0;
        $abs = abs($cents);
        $text = number_format(intdiv($abs, 100), 0, ',', '.').','.sprintf('%02d', $abs % 100);

        return ($negative ? '-' : '').$text.($withSymbol ? ' €' : '');
    }

    /** "2.340,00", "2340.5", "130" → centi. Sprejme vejico ali piko kot decimalno ločilo. */
    public static function parse(string|int|float $value): int
    {
        if (is_int($value)) {
            return $value * 100;
        }
        if (is_float($value)) {
            return (int) round($value * 100);
        }

        $value = trim(str_replace(["\u{a0}", ' ', '€'], '', $value));
        if ($value === '') {
            throw new InvalidArgumentException('Prazen znesek.');
        }

        // Zadnje ločilo (vejica ali pika), ki mu sledita 1–2 števki, je decimalno.
        if (preg_match('/^(-?)([\d.,]*?)(?:[.,](\d{1,2}))?$/', $value, $m) !== 1) {
            throw new InvalidArgumentException("Neveljaven znesek: {$value}");
        }
        $whole = str_replace(['.', ','], '', $m[2]);
        if ($whole === '' && ($m[3] ?? '') === '') {
            throw new InvalidArgumentException("Neveljaven znesek: {$value}");
        }
        $cents = ((int) ($whole === '' ? '0' : $whole)) * 100 + (int) str_pad($m[3] ?? '0', 2, '0');

        return $m[1] === '-' ? -$cents : $cents;
    }
}

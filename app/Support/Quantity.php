<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Količina je shranjena v tisočinkah (1,5 ure = 1500), da se izognemo plavajoči vejici.
 */
final class Quantity
{
    public const SCALE = 1000;

    /** 18000 → "18", 1500 → "1,5", 1250 → "1,25" */
    public static function format(int $milli): string
    {
        $text = number_format($milli / self::SCALE, 3, ',', '.');

        return rtrim(rtrim($text, '0'), ',');
    }

    public static function parse(string|int|float $value): int
    {
        if (is_int($value)) {
            return $value * self::SCALE;
        }
        if (is_float($value)) {
            return (int) round($value * self::SCALE);
        }

        $value = str_replace(["\u{a0}", ' '], '', trim($value));
        if (preg_match('/^(\d+)(?:[.,](\d{1,3}))?$/', $value, $m) !== 1) {
            throw new InvalidArgumentException("Neveljavna količina: {$value}");
        }

        return (int) $m[1] * self::SCALE + (int) str_pad($m[2] ?? '0', 3, '0');
    }
}

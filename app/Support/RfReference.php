<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Strukturirana referenca upnika po ISO 11649 (RF).
 *
 * Primer: račun 34/2026 → osnova "20260034" → "RF1320260034".
 */
final class RfReference
{
    public static function forInvoice(int $year, int $sequence): string
    {
        return self::make(sprintf('%04d%04d', $year, $sequence));
    }

    public static function make(string $payload): string
    {
        $payload = strtoupper(preg_replace('/\s+/', '', $payload));

        if ($payload === '' || strlen($payload) > 21 || ! ctype_alnum($payload)) {
            throw new InvalidArgumentException('RF referenca: osnova mora imeti 1–21 alfanumeričnih znakov.');
        }

        $check = 98 - self::mod97($payload.'RF00');

        return 'RF'.sprintf('%02d', $check).$payload;
    }

    public static function isValid(string $reference): bool
    {
        $reference = strtoupper(preg_replace('/\s+/', '', $reference));

        if (! preg_match('/^RF\d{2}[A-Z0-9]{1,21}$/', $reference)) {
            return false;
        }

        return self::mod97(substr($reference, 4).substr($reference, 0, 4)) === 1;
    }

    private static function mod97(string $value): int
    {
        $numeric = '';
        foreach (str_split($value) as $char) {
            $numeric .= ctype_alpha($char) ? (string) (ord($char) - 55) : $char;
        }

        $remainder = 0;
        foreach (str_split($numeric, 7) as $chunk) {
            $remainder = (int) (($remainder.$chunk) % 97);
        }

        return $remainder;
    }
}

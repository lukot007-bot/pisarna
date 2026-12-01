<?php

namespace App\Services\Import;

use App\Models\Customer;
use App\Models\PriceItem;
use App\Support\Money;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;

/**
 * Prebere stari Excel (list »Seznam naročnikov« in »Cenik storitev«) in pripravi predlog uvoza.
 * Nič ne zapiše v bazo – to naredi ImportApplier po potrditvi.
 */
class ExcelWorkbookParser
{
    public const CUSTOMER_SHEET = 'Seznam naročnikov';

    public const PRICE_SHEET = 'Cenik storitev';

    private const MONTHS = 'januar|februar|marec|april|maj|junij|julij|avgust|september|oktober|november|december'
        .'|jan|feb|mar|apr|jun|jul|avg|aug|sep|sept|okt|nov|dec';

    /** @return array{customers: array, price_items: array} */
    public function parse(string $path): array
    {
        $sheets = $this->readSheets($path);

        if (! isset($sheets[self::CUSTOMER_SHEET]) && ! isset($sheets[self::PRICE_SHEET])) {
            throw new RuntimeException('V datoteki ni listov »'.self::CUSTOMER_SHEET.'« ali »'.self::PRICE_SHEET.'«.');
        }

        return [
            'customers' => $this->customers($sheets[self::CUSTOMER_SHEET] ?? []),
            'price_items' => $this->priceItems($sheets[self::PRICE_SHEET] ?? []),
        ];
    }

    /** @return array<string, array<int, array>> */
    private function readSheets(string $path): array
    {
        $reader = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true));
        $reader->open($path);
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $name = $sheet->getName();
            if (! in_array($name, [self::CUSTOMER_SHEET, self::PRICE_SHEET], true)) {
                continue;
            }
            foreach ($sheet->getRowIterator() as $row) {
                $values = [];
                foreach ($row->cells as $cell) {
                    // Pri formulah vzamemo izračunano (shranjeno) vrednost.
                    $v = $cell instanceof FormulaCell ? $cell->getComputedValue() : $cell->getValue();
                    $values[] = is_string($v) ? self::clean($v) : $v;
                }
                $sheets[$name][] = $values;
            }
        }
        $reader->close();

        return $sheets;
    }

    public static function clean(string $value): string
    {
        $value = str_replace(["\u{00A0}", "\u{200B}", "\u{FEFF}", "\t"], ' ', $value);

        return trim(preg_replace('/ {2,}/', ' ', $value));
    }

    private function customers(array $rows): array
    {
        [$headerIndex, $col] = $this->findHeader($rows, 'Naziv');
        if ($headerIndex === null) {
            return [];
        }

        $existing = Customer::all();
        $result = [];
        for ($i = $headerIndex + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $name = (string) ($row[$col] ?? '');
            // Seznam se konča pri prvi prazni vrstici (spodaj so ostanki predloge).
            if ($name === '') {
                break;
            }

            $address = (string) ($row[$col + 1] ?? '');
            $post = (string) ($row[$col + 2] ?? '');
            $taxRaw = trim((string) ($row[$col + 3] ?? ''));

            preg_match('/^(\d{4})\s+(.+)$/u', $post, $m);
            $isVatPayer = (bool) preg_match('/^SI/i', $taxRaw);
            $tax = preg_replace('/\D/', '', $taxRaw) ?: null;

            $hints = [];
            if ($tax && ! Customer::isValidSlovenianTaxNumber($tax)) {
                $hints[] = 'Davčna številka ne prestane kontrole.';
            }
            if (! $isVatPayer && $tax) {
                $hints[] = 'Ni zavezanec za DDV (številka brez »SI«) – preveri.';
            }

            $match = $existing->first(fn (Customer $c) => ($tax && $c->tax_number === $tax)
                || mb_strtolower($c->name) === mb_strtolower($name));
            if ($match) {
                $hints[] = 'Že obstaja (#'.$match->id.').';
            }

            $result[] = [
                'name' => $name,
                'address' => $address ?: null,
                'postal_code' => $m[1] ?? null,
                'city' => $m[2] ?? ($post ?: null),
                'tax_number' => $tax,
                'is_vat_payer' => $isVatPayer,
                'existing_id' => $match?->id,
                'action' => $match ? 'skip' : 'import',
                'hints' => $hints,
            ];
        }

        return $result;
    }

    private function priceItems(array $rows): array
    {
        [$headerIndex, $col] = $this->findHeader($rows, 'Storitev');
        if ($headerIndex === null) {
            return [];
        }

        $items = [];
        for ($i = $headerIndex + 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            $name = (string) ($row[$col] ?? '');
            if ($name === '') {
                continue;
            }
            $unit = mb_strtolower((string) ($row[$col + 1] ?? ''));
            $priceRaw = $row[$col + 2] ?? null;
            $price = ($priceRaw === null || $priceRaw === '') ? null : Money::parse(is_string($priceRaw) ? $priceRaw : (float) $priceRaw);

            $items[] = ['row' => $i + 1, 'name' => $name, 'unit' => $unit, 'price_cents' => $price,
                'action' => 'active', 'hints' => [], 'group' => null];
        }

        $this->applyHeuristics($items);

        return $items;
    }

    private function applyHeuristics(array &$items): void
    {
        $existing = PriceItem::all()->map(fn ($p) => mb_strtolower($p->name).'|'.$p->unit)->flip();

        foreach ($items as &$item) {
            if ($item['unit'] === '' && $item['price_cents'] === null) {
                if (preg_match('/[-–]\s*$/u', $item['name'])) {
                    $item['action'] = 'skip';
                    $item['hints'][] = 'Videti je kot naslov skupine, ne postavka.';

                    continue;
                }
            }
            if ($item['unit'] === '') {
                $item['unit'] = 'kos';
                $item['hints'][] = 'Brez enote – predlagam »kos«.';
            }
            if ($item['price_cents'] === null) {
                $item['action'] = 'inactive';
                $item['hints'][] = 'Brez cene – uvozi kot neaktivno (ali kot aktivno s prosto ceno).';
            }
            if (self::looksOneOff($item['name'])) {
                $item['action'] = 'inactive';
                $item['hints'][] = 'Enkratna postavka – predlagam arhiv (neaktivno).';
            }
            if (isset($existing[mb_strtolower($item['name']).'|'.$item['unit']])) {
                $item['action'] = 'skip';
                $item['hints'][] = 'Že obstaja v ceniku.';
            }
        }
        unset($item);

        // Konflikti: isto ime večkrat.
        $byName = [];
        foreach ($items as $idx => $item) {
            $byName[mb_strtolower($item['name'])][] = $idx;
        }
        $groupNo = 0;
        foreach ($byName as $indexes) {
            if (count($indexes) < 2) {
                continue;
            }
            $groupNo++;
            $seen = [];
            foreach ($indexes as $idx) {
                $item = &$items[$idx];
                $item['group'] = $groupNo;
                $key = $item['unit'].'|'.$item['price_cents'];
                $sameUnitPrices = array_unique(array_map(fn ($j) => $items[$j]['price_cents'],
                    array_filter($indexes, fn ($j) => $items[$j]['unit'] === $item['unit'])));
                $sameUnit = count($sameUnitPrices) > 1;

                if (isset($seen[$key])) {
                    $item['action'] = 'skip';
                    $item['hints'][] = 'Enaka kot vrstica '.$seen[$key].' – združi (izpusti).';
                } elseif ($sameUnit) {
                    if ($item['price_cents'] !== null) {
                        $item['name'] .= ' ('.Money::format($item['price_cents']).')';
                    }
                    $item['hints'][] = 'Isto ime in enota z različno ceno – predlagam preimenovanje.';
                } else {
                    $item['hints'][] = 'Isto ime z drugo enoto – dovoljeno, preveri.';
                }
                $seen[$key] ??= $item['row'];
                unset($item);
            }
        }

        // Predlog: ena postavka s prosto ceno namesto serije enkratnih (npr. »Obračun honorarjev Gasilec - feb26«).
        $prefixes = [];
        foreach ($items as $item) {
            if (preg_match('/^(.+?)\s+-\s+(?:'.self::MONTHS.'|\d)/iu', $item['name'], $m) && self::looksOneOff($item['name'])) {
                $prefixes[$m[1]][] = $item['row'];
            }
        }
        foreach ($prefixes as $prefix => $rows) {
            if (count($rows) < 3 || isset($existing[mb_strtolower($prefix).'|kos'])) {
                continue;
            }
            $items[] = ['row' => null, 'name' => $prefix, 'unit' => 'kos', 'price_cents' => null, 'action' => 'active',
                'group' => null, 'hints' => ['Predlog: ena postavka s prosto ceno namesto '.count($rows).' enkratnih (vrstice '.implode(', ', $rows).'). Obdobje vpišeš v opis vrstice na računu.']];
        }
    }

    public static function looksOneOff(string $name): bool
    {
        return (bool) preg_match('/\b(?:'.self::MONTHS.')\s*\d{0,4}\b|\b\d{1,2}-\d{4}\b|\b(?:19|20)\d{2}\b|^Dodatna storitev - /iu', $name);
    }

    /** @return array{0: ?int, 1: int} indeks vrstice z glavo in stolpec */
    private function findHeader(array $rows, string $label): array
    {
        foreach ($rows as $i => $row) {
            foreach ($row as $c => $value) {
                if (is_string($value) && mb_strtolower($value) === mb_strtolower($label)) {
                    return [$i, $c];
                }
            }
        }

        return [null, 0];
    }
}

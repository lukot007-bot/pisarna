<?php

namespace App\Services\Import;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\PastInvoice;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;

/**
 * Uvoz preteklih računov iz Excelove »Evidence prihodkov« (listi EIR20 … EIR26).
 * Glava: Zap. št., Datum knjižbe, Št.listine, Datum listine, Datum opravljene storitve,
 * Opis dogodka, Naziv stranke, Čisti prihodki …, Skupni znesek prihodkov.
 * Ponovni uvoz posodobi obstoječe vrstice (po številki), računi iz Pisarne se preskočijo.
 */
class PastInvoiceImporter
{
    /** @return array{rows: array<int, array>, problems: string[], sheets: string[]} */
    public function parse(string $path): array
    {
        $reader = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true));
        $reader->open($path);

        $rows = [];
        $problems = [];
        $sheets = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $map = null;
            $found = 0;
            foreach ($sheet->getRowIterator() as $n => $row) {
                $cells = array_map(fn ($c) => $c instanceof FormulaCell ? $c->getComputedValue() : $c->getValue(), $row->cells);
                if ($map === null) {
                    $map = $this->headerMap($cells);

                    continue;
                }
                $first = $this->text($cells[$map['seq'] ?? -1] ?? null);
                if (mb_strtoupper($first) === 'SKUPAJ') {
                    break;
                }
                $parsed = $this->row($cells, $map, $sheet->getName(), $n, $problems);
                if ($parsed) {
                    $rows[$parsed['number']] = $parsed;
                    $found++;
                }
            }
            if ($map !== null) {
                $sheets[] = $sheet->getName().' ('.$found.')';
            }
        }
        $reader->close();

        if (! $sheets) {
            throw new RuntimeException('V datoteki ni lista z glavo »Št.listine« (evidenca prihodkov).');
        }

        $rows = array_values($rows);
        usort($rows, fn ($a, $b) => [$a['year'], $a['seq']] <=> [$b['year'], $b['seq']]);

        return ['rows' => $rows, 'problems' => $problems, 'sheets' => $sheets];
    }

    /** @return array{created: int, updated: int, skipped: int} */
    public function apply(array $parsed): array
    {
        $inApp = Invoice::whereNotNull('number')->pluck('number')->flip();
        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        DB::transaction(function () use ($parsed, $inApp, &$result) {
            foreach ($parsed['rows'] as $row) {
                if (isset($inApp[$row['number']])) {
                    $result['skipped']++;

                    continue;
                }
                $past = PastInvoice::firstOrNew(['number' => $row['number']]);
                $result[$past->exists ? 'updated' : 'created']++;
                $past->fill($row)->save();
            }
        });

        AuditLog::record('import.past_invoices', null,
            "Uvoz preteklih računov: {$result['created']} novih, {$result['updated']} posodobljenih", $result);

        return $result;
    }

    private function headerMap(array $cells): ?array
    {
        $norm = fn ($v) => is_string($v) ? mb_strtolower(preg_replace('/[\s.]+/u', '', $v)) : '';
        $keys = [];
        foreach ($cells as $i => $v) {
            $h = $norm($v);
            match (true) {
                $h === 'zapšt' => $keys['seq'] = $i,
                $h === 'štlistine' => $keys['number'] = $i,
                $h === 'datumlistine' => $keys['date'] = $i,
                str_starts_with($h, 'datumopravljene') => $keys['service'] = $i,
                str_starts_with($h, 'opis') => $keys['description'] = $i,
                str_starts_with($h, 'nazivstranke') => $keys['customer'] = $i,
                str_starts_with($h, 'čistiprihodki') => $keys['net'] = $i,
                str_starts_with($h, 'skupni') => $keys['total'] = $i,
                default => null,
            };
        }

        return isset($keys['number'], $keys['date'], $keys['customer']) && (isset($keys['total']) || isset($keys['net'])) ? $keys : null;
    }

    private function row(array $cells, array $map, string $sheet, int $n, array &$problems): ?array
    {
        $rawNumber = $this->text($cells[$map['number']] ?? null);
        $amount = $cells[$map['total'] ?? $map['net']] ?? null;
        if ((! is_numeric($amount) || (float) $amount == 0.0) && isset($map['net'])) {
            $amount = $cells[$map['net']] ?? null;
        }
        $amountCents = is_numeric($amount) ? (int) round((float) $amount * 100) : 0;
        $date = $this->date($cells[$map['date']] ?? null);
        $customer = $this->text($cells[$map['customer']] ?? null);

        if ($rawNumber === '' && $amountCents === 0) {
            return null;
        }
        if ($amountCents === 0 && ! $date && $customer === '') {
            return null; // pripravljena prazna vrstica (npr. »38/2026«)
        }
        $where = "{$sheet}, vrstica {$n}";
        if (! preg_match('~^0*(\d+)\s*/\s*(\d{4})$~', $rawNumber, $m)) {
            $problems[] = "{$where}: številka »{$rawNumber}« ni v obliki N/LLLL – preskočeno.";

            return null;
        }
        $number = ((int) $m[1]).'/'.$m[2];
        if (! $date) {
            $problems[] = "{$where}: račun {$number} nima datuma listine – preskočeno.";

            return null;
        }
        if ($amountCents <= 0) {
            $problems[] = "{$where}: račun {$number} nima zneska – preskočeno.";

            return null;
        }

        return [
            'number' => $number,
            'year' => (int) $m[2],
            'seq' => (int) $m[1],
            'issue_date' => $date,
            'service_period' => $this->period($cells[$map['service'] ?? -1] ?? null),
            'description' => mb_substr($this->text($cells[$map['description'] ?? -1] ?? null), 0, 255) ?: null,
            'customer_name' => mb_substr($customer, 0, 255) ?: '(brez naziva)',
            'amount_cents' => $amountCents,
        ];
    }

    private function text(mixed $v): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) ($v instanceof DateTimeInterface ? $v->format('j.n.Y') : $v)));
    }

    private function date(mixed $v): ?string
    {
        if ($v instanceof DateTimeInterface) {
            return $v->format('Y-m-d');
        }
        if (is_string($v) && preg_match('/^\s*(\d{1,2})\s*[.,]\s*(\d{1,2})\s*[.,]\s*(\d{4})\s*$/', $v, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1])->toDateString();
        }

        return null;
    }

    private function period(mixed $v): ?string
    {
        $t = $this->text($v);

        return $t === '' ? null : mb_substr(preg_replace('/\s*-\s*/', ' – ', $t), 0, 64);
    }
}

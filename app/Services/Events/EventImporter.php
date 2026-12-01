<?php

namespace App\Services\Events;

use App\Models\AuditLog;
use App\Models\EventSettlement;
use App\Models\Invoice;
use App\Models\WorkEvent;
use App\Support\SlovenianDate;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;

/**
 * Uvoz evidence dogodkov iz Excela (»Astera foto agencija – tabela dogodkov«).
 * Stolpci: ID, Mesec, Datum, Tip, Šport, Ime, Kraj, Ura začetka, Ura konca, (ure), Prevoz, Začetni km, Končni km, (km), Opomba, Št. računa.
 * Št. računa je združena celica čez dogodke istega obračuna.
 */
class EventImporter
{
    /** @return array{events: array<int, array>, settlements: array<int, array>, problems: string[]} */
    public function parse(string $path): array
    {
        $reader = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true, SHOULD_LOAD_MERGE_CELLS: true));
        $reader->open($path);

        $rows = [];
        $merges = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            $n = 0;
            foreach ($sheet->getRowIterator() as $row) {
                $n++;
                $rows[$n] = array_map(fn ($c) => $c instanceof FormulaCell ? $c->getComputedValue() : $c->getValue(), $row->cells);
            }
            $merges = $sheet->getMergeCells();
            break; // samo prvi list
        }
        $reader->close();

        // Glava
        $header = null;
        $col = 0;
        foreach ($rows as $n => $r) {
            foreach ($r as $c => $v) {
                if (is_string($v) && trim($v) === 'ID') {
                    $header = $n;
                    $col = $c;
                    break 2;
                }
            }
        }
        if (! $header) {
            throw new RuntimeException('V datoteki ni tabele z glavo »ID«.');
        }

        $events = [];
        $problems = [];
        $invoiceByRow = [];
        foreach ($rows as $n => $r) {
            if ($n <= $header) {
                continue;
            }
            $code = trim((string) ($r[$col] ?? ''));
            $dateRaw = $r[$col + 2] ?? null;
            if ($code === '' || $dateRaw === null || $dateRaw === '') {
                continue;
            }
            $date = $this->date($dateRaw);
            if (! $date) {
                $problems[] = "{$code}: neveljaven datum »{$dateRaw}« – preskočeno.";

                continue;
            }
            $month = trim((string) ($r[$col + 1] ?? ''));
            $expected = SlovenianDate::MONTHS[(int) $date->format('n')];
            if ($month !== '' && mb_strtolower($month) !== mb_strtolower($expected)) {
                $problems[] = "{$code}: mesec »{$month}« se ne ujema z datumom {$date->format('j.n.Y')} – uporabljen je datum.";
            }

            $events[] = [
                'row' => $n,
                'code' => $code,
                'date' => $date->toDateString(),
                'type' => trim((string) ($r[$col + 3] ?? '')) ?: 'Tekma',
                'sport' => trim((string) ($r[$col + 4] ?? '')) ?: null,
                'name' => trim((string) ($r[$col + 5] ?? '')) ?: '(brez imena)',
                'location' => trim((string) ($r[$col + 6] ?? '')) ?: null,
                'starts_at' => $this->time($r[$col + 7] ?? null),
                'ends_at' => $this->time($r[$col + 8] ?? null),
                'transport' => mb_strtolower(trim((string) ($r[$col + 10] ?? ''))) ?: 'lasten',
                'km_start' => is_numeric($r[$col + 11] ?? null) ? (int) $r[$col + 11] : null,
                'km_end' => is_numeric($r[$col + 12] ?? null) ? (int) $r[$col + 12] : null,
                'note' => trim((string) ($r[$col + 14] ?? '')) ?: null,
            ];
            $inv = trim((string) ($r[$col + 15] ?? ''));
            if ($inv !== '') {
                $invoiceByRow[$n] = $inv;
            }
        }

        // Obračuni iz združenih celic v stolpcu »Št. računa« (in posameznih celic)
        $invColLetter = $this->letter($col + 15);
        $groups = [];
        foreach ($merges as $range) {
            if (preg_match('/^'.$invColLetter.'(\d+):'.$invColLetter.'(\d+)$/', $range, $m) && isset($invoiceByRow[(int) $m[1]])) {
                $groups[(int) $m[1]] = [(int) $m[1], (int) $m[2], $invoiceByRow[(int) $m[1]]];
            }
        }
        foreach ($invoiceByRow as $n => $inv) {
            $groups[$n] ??= [$n, $n, $inv];
        }
        ksort($groups);

        $settlements = [];
        foreach ($groups as [$from, $to, $inv]) {
            $members = array_values(array_filter($events, fn ($e) => $e['row'] >= $from && $e['row'] <= $to));
            if (! $members) {
                continue;
            }
            $dates = array_column($members, 'date');
            $settlements[] = [
                'invoice_number' => $inv,
                'period_from' => min($dates),
                'period_to' => max($dates),
                'codes' => array_column($members, 'code'),
            ];
        }

        return ['events' => $events, 'settlements' => $settlements, 'problems' => $problems];
    }

    /** @return array{events:int, settlements:int} */
    public function apply(array $parsed): array
    {
        return DB::transaction(function () use ($parsed) {
            $created = 0;
            foreach ($parsed['events'] as $e) {
                if (WorkEvent::where('code', $e['code'])->exists()) {
                    continue;
                }
                $event = new WorkEvent(array_diff_key($e, ['row' => 1]));
                $event->save();
                $created++;
            }

            $settled = 0;
            foreach ($parsed['settlements'] as $s) {
                if (EventSettlement::where('invoice_number', $s['invoice_number'])->exists()) {
                    continue;
                }
                $events = WorkEvent::whereIn('code', $s['codes'])->whereNull('settlement_id')->get();
                if ($events->isEmpty()) {
                    continue;
                }
                $invoice = Invoice::where('number', $s['invoice_number'])->first();
                $settlement = EventSettlement::create([
                    'period_from' => $s['period_from'],
                    'period_to' => $s['period_to'],
                    'events_count' => $events->count(),
                    'minutes' => $events->sum('minutes'),
                    'km' => $events->sum('km'),
                    'invoice_id' => $invoice?->id,
                    'invoice_number' => $invoice ? null : $s['invoice_number'],
                    'note' => 'Uvoženo iz Excela',
                ]);
                WorkEvent::whereIn('id', $events->pluck('id'))->update(['settlement_id' => $settlement->id]);
                $settled++;
            }

            AuditLog::record('import.events', null, "Astera: uvoženih dogodkov {$created}, obračunov {$settled}");

            return ['events' => $created, 'settlements' => $settled];
        });
    }

    private function date(mixed $v): ?Carbon
    {
        if ($v instanceof DateTimeInterface) {
            return Carbon::instance($v)->startOfDay();
        }
        $v = trim((string) $v);
        if (preg_match('/^(\d{1,2})\.\s*(\d{1,2})\.\s*(\d{4})$/', $v, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return Carbon::create((int) $m[3], (int) $m[2], (int) $m[1]);
        }

        return null;
    }

    private function time(mixed $v): ?string
    {
        if ($v instanceof DateTimeInterface) {
            return $v->format('H:i');
        }
        if (is_numeric($v)) { // del dneva
            $min = (int) round(((float) $v) * 24 * 60);

            return sprintf('%02d:%02d', intdiv($min, 60) % 24, $min % 60);
        }
        $v = trim((string) $v);

        return preg_match('/^(\d{1,2})[:.](\d{2})$/', $v, $m) ? sprintf('%02d:%02d', $m[1], $m[2]) : null;
    }

    private function letter(int $index): string
    {
        $s = '';
        for ($i = $index + 1; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }
}

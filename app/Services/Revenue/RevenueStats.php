<?php

namespace App\Services\Revenue;

use App\Models\Invoice;
use App\Models\PastInvoice;
use App\Settings\Settings;
use Illuminate\Support\Carbon;

/**
 * Prihodki po datumu izdaje: izdani in plačani računi iz Pisarne (brez osnutkov in storniranih)
 * ter pretekli računi iz Excelove evidence.
 */
class RevenueStats
{
    /** Opozorilo, ko je dosežen ta delež praga (v odstotkih). */
    public const WARN_PERCENT = 80;

    public function __construct(private Settings $settings) {}

    public function between(Carbon $from, Carbon $to): int
    {
        $app = (int) Invoice::query()->whereIn('status', ['issued', 'paid'])
            ->whereDate('issue_date', '>=', $from)->whereDate('issue_date', '<=', $to)->sum('total_cents');
        $past = (int) PastInvoice::query()->notInApp()
            ->whereDate('issue_date', '>=', $from)->whereDate('issue_date', '<=', $to)->sum('amount_cents');

        return $app + $past;
    }

    public function year(int $year): int
    {
        return $this->between(Carbon::create($year, 1, 1), Carbon::create($year, 12, 31));
    }

    /**
     * Pragovi za pregled: DDV (zadnjih 12 mesecev, tekoče leto) in normirani odhodki
     * (lansko leto, povprečje zadnjih dveh let, letos). Zneski v centih.
     *
     * @return array<int, array{label: string, hint: string, value: int, limit: int, percent: int, warn: bool}>
     */
    public function thresholds(?Carbon $today = null): array
    {
        $today = ($today ?? today())->copy()->startOfDay();
        $y = $today->year;
        $lastYear = $this->year($y - 1);
        $thisYear = $this->between(Carbon::create($y, 1, 1), $today);

        $vat12 = $this->settings->int('vat_threshold') * 100;
        $vatYear = $this->settings->int('vat_threshold_year') * 100;
        $flat = $this->settings->int('flat_rate_limit') * 100;

        $items = [
            ['DDV – zadnjih 12 mesecev', $today->copy()->subYear()->addDay()->format('j.n.Y').' – '.$today->format('j.n.Y'),
                $this->between($today->copy()->subYear()->addDay(), $today), $vat12],
            ['DDV – letos', 'od 1.1.'.$y, $thisYear, $vatYear],
            ['Normiranec – lani', 'prihodki '.($y - 1), $lastYear, $flat],
            ['Normiranec – povprečje 2 let', ($y - 2).' in '.($y - 1), intdiv($lastYear + $this->year($y - 2), 2), $flat],
        ];

        return array_map(function ($i) {
            [$label, $hint, $value, $limit] = $i;
            $percent = $limit > 0 ? (int) floor($value * 100 / $limit) : 0;

            return compact('label', 'hint', 'value', 'limit', 'percent') + ['warn' => $limit > 0 && $percent >= self::WARN_PERCENT];
        }, array_filter($items, fn ($i) => $i[3] > 0));
    }
}

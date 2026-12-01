<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class BillingRule extends Model
{
    protected $fillable = ['customer_id', 'name', 'statement_label', 'period_start_day', 'unit', 'price_cents',
        'line_description', 'number_pattern', 'rota_enabled', 'rota_anchor_date', 'rota_anchor_position',
        'rota_sequence', 'show_zero_days', 'active'];

    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'period_start_day' => 'integer',
            'rota_enabled' => 'boolean',
            'rota_anchor_date' => 'date',
            'rota_anchor_position' => 'integer',
            'show_zero_days' => 'boolean',
            'active' => 'boolean',
        ];
    }

    public static function proPlusDefaults(): array
    {
        return [
            'name' => 'PRO PLUS – dežurstvo',
            'statement_label' => 'Pro Plus d.o.o.',
            'period_start_day' => 16,
            'unit' => 'termin',
            'price_cents' => 13000,
            'line_description' => 'Fotografiranje - Pro Plus',
            'number_pattern' => 'T{MM}{YYYY}-PROPLUS',
            'rota_enabled' => true,
            'rota_anchor_date' => '2026-10-19',
            'rota_anchor_position' => 2,
            'rota_sequence' => '3,2,1',
            'show_zero_days' => true,
            'active' => true,
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(WorkEntry::class);
    }

    public function statements(): HasMany
    {
        return $this->hasMany(Statement::class);
    }

    /**
     * Obdobje, ki se konča v mesecu $year-$month (pri začetnem dnevu 16: od 16. prejšnjega do 15. tega meseca).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function periodEndingIn(int $year, int $month): array
    {
        $start = max(1, min(28, $this->period_start_day));
        $endMonth = Carbon::create($year, $month, 1);

        if ($start === 1) {
            return [$endMonth->copy()->startOfMonth(), $endMonth->copy()->endOfMonth()->startOfDay()];
        }

        return [$endMonth->copy()->subMonthNoOverflow()->day($start), $endMonth->copy()->day($start - 1)];
    }

    /** Leto in mesec konca obdobja, v katerega pade datum. @return array{0:int,1:int} */
    public function periodKeyFor(Carbon $date): array
    {
        $start = max(1, min(28, $this->period_start_day));
        $end = $start > 1 && $date->day >= $start ? $date->copy()->startOfMonth()->addMonthNoOverflow() : $date->copy()->startOfMonth();

        return [(int) $end->year, (int) $end->month];
    }

    public function statementNumber(Carbon $periodTo): string
    {
        return strtr($this->number_pattern, [
            '{MM}' => $periodTo->format('m'),
            '{YYYY}' => $periodTo->format('Y'),
            '{M}' => $periodTo->format('n'),
        ]);
    }

    /**
     * Mesto v vrsti dežurstva za dan: menja se vsak ponedeljek po zaporedju (privzeto 3 → 2 → 1 → 3).
     */
    public function rotaPositionFor(Carbon $date): ?int
    {
        if (! $this->rota_enabled || ! $this->rota_anchor_date || ! $this->rota_anchor_position) {
            return null;
        }

        $sequence = array_map('intval', array_filter(explode(',', $this->rota_sequence), 'strlen'));
        $anchorIndex = array_search($this->rota_anchor_position, $sequence, true);
        if (! $sequence || $anchorIndex === false) {
            return null;
        }

        $anchorMonday = $this->rota_anchor_date->copy()->startOfWeek(Carbon::MONDAY);
        $monday = $date->copy()->startOfDay()->startOfWeek(Carbon::MONDAY);
        $weeks = intdiv((int) round($anchorMonday->diffInDays($monday, false)), 7);
        $count = count($sequence);

        return $sequence[(($anchorIndex + $weeks) % $count + $count) % $count];
    }
}

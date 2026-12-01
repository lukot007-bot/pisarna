<?php

namespace App\Models;

use App\Exceptions\InvoiceLockedException;
use App\Support\SlovenianDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Dogodek v evidenci za Astero. */
class WorkEvent extends Model
{
    public const TYPES = ['Tekma', 'Dogodek', 'Tiskovka'];

    public const TRANSPORTS = ['lasten', 'z Astero', 'javni prevoz'];

    protected $fillable = ['code', 'date', 'type', 'sport', 'name', 'location', 'starts_at', 'ends_at', 'minutes',
        'transport', 'km_start', 'km_end', 'km', 'note'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'minutes' => 'integer',
            'km_start' => 'integer',
            'km_end' => 'integer',
            'km' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (WorkEvent $e) {
            if ($e->getOriginal('settlement_id') && $e->settlement_id) {
                throw new InvoiceLockedException('Dogodek je že obračunan in ga ni mogoče spreminjati.');
            }
            $e->minutes = self::minutesBetween($e->starts_at, $e->ends_at);
            $e->km = ($e->km_start !== null && $e->km_end !== null) ? max(0, $e->km_end - $e->km_start) : (int) ($e->km_end ?? 0);
        });
        static::deleting(function (WorkEvent $e) {
            if ($e->settlement_id) {
                throw new InvoiceLockedException('Obračunanega dogodka ni mogoče izbrisati.');
            }
        });
    }

    public function settlement(): BelongsTo
    {
        return $this->belongsTo(EventSettlement::class, 'settlement_id');
    }

    /** "18:00" → "20:00" = 120 min; čez polnoč se prišteje dan. */
    public static function minutesBetween(?string $start, ?string $end): int
    {
        if (! $start || ! $end || ! preg_match('/^\d{1,2}:\d{2}$/', $start) || ! preg_match('/^\d{1,2}:\d{2}$/', $end)) {
            return 0;
        }
        [$sh, $sm] = array_map('intval', explode(':', $start));
        [$eh, $em] = array_map('intval', explode(':', $end));
        $diff = ($eh * 60 + $em) - ($sh * 60 + $sm);

        return $diff < 0 ? $diff + 24 * 60 : $diff;
    }

    /** 165 → "2:45" */
    public static function hours(int $minutes): string
    {
        return intdiv($minutes, 60).':'.sprintf('%02d', $minutes % 60);
    }

    public function monthLabel(): string
    {
        return SlovenianDate::MONTHS[(int) $this->date->format('n')];
    }
}

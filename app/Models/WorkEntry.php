<?php

namespace App\Models;

use App\Exceptions\InvoiceLockedException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkEntry extends Model
{
    protected $fillable = ['billing_rule_id', 'date', 'worked', 'rota_position', 'description', 'hours',
        'calendar_event_id', 'status', 'calendar_changed'];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'worked' => 'boolean',
            'rota_position' => 'integer',
            'calendar_changed' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $guard = function (WorkEntry $entry) {
            $locked = Statement::query()
                ->where('billing_rule_id', $entry->billing_rule_id)
                ->where('status', 'locked')
                ->whereDate('period_from', '<=', $entry->date)
                ->whereDate('period_to', '>=', $entry->date)
                ->exists();
            if ($locked) {
                throw new InvoiceLockedException('Obdobje je zaklenjeno – najprej ponovno odpri obračun.');
            }
        };
        static::saving($guard);
        static::deleting($guard);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(BillingRule::class, 'billing_rule_id');
    }
}

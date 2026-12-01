<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Obračun Astere: poslana evidenca za obdobje, znesek (ga sporoči Astera) in račun. */
class EventSettlement extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'sent_at' => 'datetime',
            'amount_cents' => 'integer',
            'events_count' => 'integer',
            'minutes' => 'integer',
            'km' => 'integer',
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(WorkEvent::class, 'settlement_id')->orderBy('date')->orderBy('code');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function label(): string
    {
        return d($this->period_from).' – '.d($this->period_to);
    }

    /** Številka računa: iz Pisarne ali vpisana (pretekli računi). */
    public function invoiceNumber(): ?string
    {
        return $this->invoice?->number ?? $this->invoice_number;
    }

    public function pdfFileName(): string
    {
        return 'Astera_evidenca_'.$this->period_from->format('Y-m-d').'_'.$this->period_to->format('Y-m-d').'.pdf';
    }
}

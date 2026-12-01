<?php

namespace App\Models;

use App\Support\SlovenianDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Statement extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'period_from' => 'date',
            'period_to' => 'date',
            'document_date' => 'date',
            'locked_at' => 'datetime',
            'rows_snapshot' => 'array',
            'price_cents' => 'integer',
            'days_worked' => 'integer',
            'total_cents' => 'integer',
        ];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(BillingRule::class, 'billing_rule_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function isLocked(): bool
    {
        return $this->status === 'locked';
    }

    /** "2026-11" – ključ obdobja v URL-ju (mesec konca obdobja). */
    public function periodKey(): string
    {
        return $this->period_to->format('Y-m');
    }

    public function monthLabel(): string
    {
        return SlovenianDate::monthYear($this->period_to);
    }

    public function pdfFileName(): string
    {
        return preg_replace('/[^A-Za-z0-9_.-]+/', '_', $this->number).'.pdf';
    }
}

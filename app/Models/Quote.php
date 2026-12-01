<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'issue_date' => 'date',
            'valid_until' => 'date',
            'sent_at' => 'datetime',
            'decided_at' => 'datetime',
            'discount_bp' => 'integer',
            'subtotal_cents' => 'integer',
            'discount_cents' => 'integer',
            'total_cents' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(QuoteLine::class)->orderBy('position')->orderBy('id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function isEditable(): bool
    {
        return in_array($this->status, [QuoteStatus::Draft, QuoteStatus::Sent], true) && ! $this->invoice_id;
    }

    /** Poslana ponudba, ki ji je potekel rok veljavnosti. */
    public function isExpired(): bool
    {
        return $this->status === QuoteStatus::Sent && $this->valid_until->lt(today());
    }

    public function statusLabel(): string
    {
        return $this->isExpired() ? 'Potekla' : $this->status->label();
    }

    public function statusClass(): string
    {
        return $this->isExpired() ? 'bg-amber-100 text-amber-800' : $this->status->badgeClass();
    }

    public function hasLineDiscounts(): bool
    {
        return $this->lines->contains(fn (QuoteLine $l) => $l->discount_bp > 0);
    }

    public function downloadName(?string $pattern = null): string
    {
        $name = strtr($pattern ?: 'LKPhoto_{leto}_Ponudba_{st}-{zadeva}', [
            '{leto}' => (string) $this->year,
            '{st}' => sprintf('%03d', $this->seq),
            '{stevilka}' => $this->number,
            '{zadeva}' => (string) $this->subject,
            '{narocnik}' => (string) $this->customer?->name,
        ]);
        $name = preg_replace('/\s+/u', '_', trim($name));
        $name = preg_replace('/[^\p{L}\p{N}_.-]+/u', '', $name);
        $name = trim(preg_replace('/_{2,}/', '_', $name), '_-.');

        return ($name !== '' ? $name : $this->number).'.pdf';
    }
}

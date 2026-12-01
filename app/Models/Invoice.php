<?php

namespace App\Models;

use App\Enums\InvoiceSource;
use App\Enums\InvoiceStatus;
use App\Exceptions\InvoiceLockedException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property InvoiceStatus $status
 * @property Carbon|null $issue_date
 * @property Carbon|null $due_date
 */
class Invoice extends Model
{
    use HasFactory;

    /** Polja, ki se smejo spremeniti tudi po izdaji (prehodi stanja). */
    public const MUTABLE_AFTER_ISSUE = ['status', 'paid_at', 'cancelled_at', 'cancel_reason',
        'cancel_notice_path', 'internal_note', 'updated_at'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => InvoiceStatus::class,
            'source' => InvoiceSource::class,
            'customer_snapshot' => 'array',
            'issuer_snapshot' => 'array',
            'issue_date' => 'date',
            'due_date' => 'date',
            'service_from' => 'date',
            'service_to' => 'date',
            'paid_at' => 'date',
            'issued_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'discount_bp' => 'integer',
            'subtotal_cents' => 'integer',
            'discount_cents' => 'integer',
            'total_cents' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Invoice $invoice) {
            $original = $invoice->getOriginal('status');
            if ($original === InvoiceStatus::Draft) {
                return;
            }
            $forbidden = array_diff(array_keys($invoice->getDirty()), self::MUTABLE_AFTER_ISSUE);
            if ($forbidden) {
                throw new InvoiceLockedException('Izdanega računa ni mogoče spreminjati ('.implode(', ', $forbidden).').');
            }
        });

        static::deleting(function (Invoice $invoice) {
            if ($invoice->getOriginal('status') !== InvoiceStatus::Draft) {
                throw new InvoiceLockedException('Izdanega računa ni mogoče izbrisati.');
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('position')->orderBy('id');
    }

    public function replaces(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'replaces_invoice_id');
    }

    public function replacement(): HasOne
    {
        return $this->hasOne(Invoice::class, 'replaces_invoice_id');
    }

    public function isDraft(): bool
    {
        return $this->status === InvoiceStatus::Draft;
    }

    public function isOverdue(): bool
    {
        return $this->status === InvoiceStatus::Issued
            && $this->due_date !== null
            && $this->due_date->lt(today());
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', InvoiceStatus::Issued)->whereDate('due_date', '<', today());
    }

    /** Podatki naročnika: zamrznjeni posnetek po izdaji, trenutni podatki pri osnutku. */
    public function customerData(): array
    {
        return $this->customer_snapshot ?? $this->customer?->snapshot() ?? [];
    }

    public function customerName(): string
    {
        return (string) ($this->customerData()['name'] ?? '');
    }

    public function displayNumber(): string
    {
        return $this->number ?? 'osnutek #'.$this->id;
    }

    /** Ime datoteke PDF, npr. "Racun_34-2026.pdf". */
    public function pdfFileName(): string
    {
        return 'Racun_'.str_replace('/', '-', (string) $this->number).'.pdf';
    }

    /**
     * Ime datoteke za prenos po vzorcu iz nastavitev, npr. "LKPhoto_2026_Račun_034-December_2026.pdf".
     * Oznake: {leto}, {st} (zaporedna, 3 mesta), {stevilka} (34-2026), {zadeva}, {narocnik}.
     */
    public function downloadName(?string $pattern = null, string $kind = 'Račun'): string
    {
        $pattern = $pattern ?: 'LKPhoto_{leto}_Račun_{st}-{zadeva}';
        if ($kind !== 'Račun') {
            $pattern = str_replace('Račun', $kind, $pattern);
        }

        $name = strtr($pattern, [
            '{leto}' => (string) $this->year,
            '{st}' => sprintf('%03d', (int) $this->seq),
            '{stevilka}' => str_replace('/', '-', (string) $this->number),
            '{zadeva}' => (string) $this->subject,
            '{narocnik}' => (string) $this->customerName(),
        ]);
        $name = preg_replace('/\s+/u', '_', trim($name));
        $name = preg_replace('/[^\p{L}\p{N}_.-]+/u', '', $name);
        $name = trim(preg_replace('/_{2,}/', '_', $name), '_-.');

        return ($name !== '' ? $name : $this->pdfFileName()).(str_ends_with($name, '.pdf') ? '' : '.pdf');
    }

    public function serviceText(): ?string
    {
        if (! $this->service_from) {
            return null;
        }
        if (! $this->service_to || $this->service_to->equalTo($this->service_from)) {
            return $this->service_from->format('j.n.Y');
        }

        return $this->service_from->format('j.n.Y').' - '.$this->service_to->format('j.n.Y');
    }

    public function hasLineDiscounts(): bool
    {
        return $this->lines->contains(fn (InvoiceLine $l) => $l->discount_bp > 0);
    }
}

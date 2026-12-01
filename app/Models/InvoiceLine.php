<?php

namespace App\Models;

use App\Exceptions\InvoiceLockedException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLine extends Model
{
    protected $fillable = ['position', 'price_item_id', 'description', 'unit', 'unit_price_cents',
        'quantity_milli', 'discount_bp', 'amount_cents'];

    protected $touches = [];

    protected function casts(): array
    {
        return [
            'unit_price_cents' => 'integer',
            'quantity_milli' => 'integer',
            'discount_bp' => 'integer',
            'amount_cents' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        $guard = function (InvoiceLine $line) {
            $invoice = $line->invoice()->first();
            if ($invoice && ! $invoice->isDraft()) {
                throw new InvoiceLockedException('Vrstic izdanega računa ni mogoče spreminjati.');
            }
        };
        static::creating($guard);
        static::updating($guard);
        static::deleting($guard);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function priceItem(): BelongsTo
    {
        return $this->belongsTo(PriceItem::class);
    }
}

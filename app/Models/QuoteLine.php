<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteLine extends Model
{
    protected $fillable = ['position', 'price_item_id', 'description', 'unit', 'unit_price_cents',
        'quantity_milli', 'discount_bp', 'amount_cents'];

    protected function casts(): array
    {
        return [
            'unit_price_cents' => 'integer',
            'quantity_milli' => 'integer',
            'discount_bp' => 'integer',
            'amount_cents' => 'integer',
        ];
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }
}

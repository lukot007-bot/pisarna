<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Račun, izdan pred Pisarno (iz Excelove evidence prihodkov). */
class PastInvoice extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'year' => 'integer',
            'seq' => 'integer',
            'amount_cents' => 'integer',
        ];
    }

    /** Brez številk, ki že obstajajo kot računi v Pisarni (da se nič ne šteje dvakrat). */
    public function scopeNotInApp(Builder $query): Builder
    {
        return $query->whereNotIn('number', Invoice::query()->whereNotNull('number')->select('number'));
    }
}

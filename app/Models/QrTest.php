<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QrTest extends Model
{
    protected $fillable = ['bank', 'tested_on', 'success', 'note'];

    protected function casts(): array
    {
        return ['tested_on' => 'date', 'success' => 'boolean'];
    }
}

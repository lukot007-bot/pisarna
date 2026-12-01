<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'address', 'postal_code', 'city', 'country', 'tax_number', 'is_vat_payer',
        'is_natural_person', 'email', 'payment_days', 'note', 'archived_at'];

    protected function casts(): array
    {
        return [
            'is_vat_payer' => 'boolean',
            'is_natural_person' => 'boolean',
            'payment_days' => 'integer',
            'archived_at' => 'datetime',
        ];
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function post(): string
    {
        return trim($this->postal_code.' '.$this->city);
    }

    /**
     * Vrstica z davčno identifikacijo na računu:
     * zavezanec → "ID za DDV: SI…", sicer "Davčna št.: …".
     */
    public function taxLine(): ?string
    {
        return static::taxLineFor($this->tax_number, $this->is_vat_payer, $this->country);
    }

    public static function taxLineFor(?string $taxNumber, bool $isVatPayer, ?string $country = 'SI'): ?string
    {
        if (! $taxNumber) {
            return null;
        }

        return $isVatPayer
            ? 'ID za DDV: '.($country ?: 'SI').$taxNumber
            : 'Davčna št.: '.$taxNumber;
    }

    /** Posnetek naročnika, ki se ob izdaji zamrzne na računu. */
    public function snapshot(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'postal_code' => $this->postal_code,
            'city' => $this->city,
            'country' => $this->country,
            'tax_number' => $this->tax_number,
            'is_vat_payer' => $this->is_vat_payer,
            'is_natural_person' => $this->is_natural_person,
            'email' => $this->email,
        ];
    }

    /** Kontrola slovenske davčne številke (8 števk, modul 11). */
    public static function isValidSlovenianTaxNumber(string $number): bool
    {
        if (! preg_match('/^[1-9]\d{7}$/', $number)) {
            return false;
        }
        $sum = 0;
        for ($i = 0; $i < 7; $i++) {
            $sum += (int) $number[$i] * (8 - $i);
        }
        $check = 11 - ($sum % 11);
        if ($check === 11) {
            return false;
        }
        if ($check === 10) {
            $check = 0;
        }

        return $check === (int) $number[7];
    }
}

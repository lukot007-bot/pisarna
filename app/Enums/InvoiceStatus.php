<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Draft = 'draft';
    case Issued = 'issued';
    case Paid = 'paid';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Osnutek',
            self::Issued => 'Izdan',
            self::Paid => 'Plačan',
            self::Cancelled => 'Storniran',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 't-grey',
            self::Issued => 't-ink',
            self::Paid => 't-ok',
            self::Cancelled => 't-grey t-strike',
        };
    }
}

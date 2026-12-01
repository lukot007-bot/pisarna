<?php

namespace App\Enums;

enum QuoteStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Osnutek',
            self::Sent => 'Poslana',
            self::Accepted => 'Sprejeta',
            self::Rejected => 'Zavrnjena',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 't-grey',
            self::Sent => 't-ink',
            self::Accepted => 't-ok',
            self::Rejected => 't-grey t-strike',
        };
    }
}

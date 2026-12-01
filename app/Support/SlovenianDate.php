<?php

namespace App\Support;

use DateTimeInterface;

final class SlovenianDate
{
    public const MONTHS = [1 => 'Januar', 'Februar', 'Marec', 'April', 'Maj', 'Junij', 'Julij', 'Avgust',
        'September', 'Oktober', 'November', 'December'];

    public const WEEKDAYS = [1 => 'pon', 'tor', 'sre', 'čet', 'pet', 'sob', 'ned'];

    /** "November 2026" */
    public static function monthYear(DateTimeInterface $date): string
    {
        return self::MONTHS[(int) $date->format('n')].' '.$date->format('Y');
    }

    public static function weekday(DateTimeInterface $date): string
    {
        return self::WEEKDAYS[(int) $date->format('N')];
    }
}

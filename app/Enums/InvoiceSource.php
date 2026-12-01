<?php

namespace App\Enums;

enum InvoiceSource: string
{
    case Manual = 'manual';
    case Statement = 'statement';
    case Quote = 'quote';
}

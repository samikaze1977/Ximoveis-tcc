<?php

namespace App\Enum;

enum PriceType:string
{
    case FIXED = 'Fixed';
    case PER_HOUR = 'Per Hour';
    case PER_DAY = 'Per Day';
    case PER_SQUARE_METER = 'Per Square Meter';
    case FROM = 'From';
    case TO_BE_ARRANGED = 'To Be Arranged';
    case OTHER = 'Other';
}

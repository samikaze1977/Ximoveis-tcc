<?php

namespace App\Enum;

enum BusinessType:string
{
    case RENT = 'Rent';
    case SALE = 'Sale';
    case SEASON = 'Season';
}

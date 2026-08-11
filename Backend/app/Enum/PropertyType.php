<?php

namespace App\Enum;

enum PropertyType:string
{
    //CASA, APARTAMENTO, TERRENO, COMERCIAL, RURAL, OUTRO
    case HOUSE = 'House';
    case APARTMENT = 'Apartment';
    case LAND = 'Land';
    case COMMERCIAL = 'Commercial';
    case RURAL = 'Rural';
    case OTHER = 'Other';
}

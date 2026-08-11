<?php

namespace App\Enum;

enum AmbientType:string
{
    //INTEIRO, PRIVATIVO, COMPARTILHADO, OUTRO
    case WHOLE = 'Whole';
    case PRIVATE = 'Private';
    case SHARED = 'Shared';
    case OTHER = 'Other';
}

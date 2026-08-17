<?php

namespace App\Enum;

enum Amenities:string
{
    //GARAGEM, PISCINA, ACADEMIA, ELEVADOR, PORTARIA, MOBILIADO, AR_CONDICIONADO, VARANDA, CHURRASQUEIRA, AREA_LAZER, PET_FRIENDLY, ACESSIBILIDADE
    case PARKING = 'Parking';
    case POOL = 'Pool';
    case GYM = 'Gym';
    case ELEVATOR = 'Elevator';
    case ORDINANCE = 'Ordinance';
    case FURNISHED = 'Furnished';
    case AIR_CONDITIONING = 'Air Conditioning';
    case TERRACE = 'Terrace';
    case GRILL = 'Grill';
    case LEISURE_AREA = 'Leisure Area';
    case PET_FRIENDLY = 'Pet Friendly';
    case ACCESSIBILITY = 'Accessibility';
}

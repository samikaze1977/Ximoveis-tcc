<?php

namespace App\Enum;

enum DocumenStatus:string
{
    case REGULAR = 'Regular';
    case PENDING_REGULARIZATION = 'Pendente de regularização';
    case SUSPENDED = 'Suspenso';
    case CANCELED = 'Cancelado';
    case NULL = 'Nulo';
}

<?php

namespace App\Enum;

enum ContactType:string
{
    case PHONE = 'Phone';
    case WHATSAPP = 'Whatsapp';
    case EMAIL = 'E-mail';
    case WEBSITE = 'Website';
}

<?php

namespace App\Models;

use App\Enum\ContactType;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    protected $fillable = [
        'advertisement_id',
        'contact_type',
        'contact_name',
        'contact_value',
        'order'
    ];

    protected $casts = [
        'advertisement_id' => 'integer',
        'contact_type' => ContactType::class,
        'contact_name' => 'string',
        'contact_value' => 'string',
        'order' => 'integer'
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Admin extends Model
{
    protected $casts = [
        'user_id' => 'integer',
        'granted_by' => 'integer'
    ];
}

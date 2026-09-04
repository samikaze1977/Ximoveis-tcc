<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Admin extends Model
{
    protected $fillable = [
        'user_id',
        'granted_by'
    ];

    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'granted_by' => 'integer'
    ];
}

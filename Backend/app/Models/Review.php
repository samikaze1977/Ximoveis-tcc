<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $fillable = [
        'user_id',
        'advertisement_id',
        'score',
        'assessment'
    ];

    protected $casts = [
        'user_id' => 'integer',
        'advertisement_id' => 'integer',
        'score' => 'integer',
        'assessment' => 'string'
    ];
}

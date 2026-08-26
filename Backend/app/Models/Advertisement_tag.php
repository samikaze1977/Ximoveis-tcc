<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Advertisement_tag extends Model
{
    protected $fillable = [
        'advertisement_id',
        'tag_id',
    ];

    protected $casts = [
        'advertisement_id' => 'integer',
        'tag_id' => 'integer'
    ];
}

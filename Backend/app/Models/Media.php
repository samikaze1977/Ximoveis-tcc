<?php

namespace App\Models;

use App\Enum\MediaType;
use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $table = 'medias';

    protected $fillable = [
        'advertisement_id',
        'media_type',
        'url',
        'order'
    ];

    protected $casts = [
        'advertisement_id' => 'integer',
        'media_type' => MediaType::class,
        'url' => 'string',
        'order' => 'integer'
    ];

}

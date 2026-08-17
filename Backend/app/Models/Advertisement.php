<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Advertisement extends Model
{
    protected $fillable = [
        'created_by',
        'city_id',
        'property_id',
        'title',
        'description',
        'status',
        'type',
    ];

    protected $casts = [
        'id' => 'integer',
        'created_by' => 'integer',
        'city_id' => 'integer',
        'property_id' => 'integer',
        'title' => 'string',
        'description' => 'string',
        'status' => \App\Enum\AdvertisementStatus::class,
        'type' => \App\Enum\AdvertisementType::class,
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];
}

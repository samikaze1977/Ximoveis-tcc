<?php

namespace App\Models;

use App\Enum\AmbientType;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use Illuminate\Database\Eloquent\Model;

class User_preference extends Model
{
    protected $fillable = [
        'user_id',
        'city_id',
        'business_type',
        'property_type',
        'minimun_price',
        'maximum_price',
        'minimun_area',
        'minimun_rooms',
        'minimun_bathrooms',
        'minimun_parking',
        'neighborhood',
        'ambient_type',
        'amenities',
        'service_category',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'city_id' => 'integer',
        'business_type' => BusinessType::class,
        'property_type' => PropertyType::class,
        'minimun_price' => 'decimal:2',
        'maximum_price' => 'decimal:2',
        'minimun_area' => 'decimal:2',
        'minimun_rooms' => 'integer',
        'minimun_bathrooms' => 'integer',
        'minimun_parking' => 'integer',
        'neighborhood' => 'string',
        'ambient_type' => AmbientType::class,
        'amenities' => 'string',
        'service_category' => 'string',
    ];
}

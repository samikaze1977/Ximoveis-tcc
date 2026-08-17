<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Model;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use App\Enum\AmbientType;
use App\Enum\Amenities;

class Property extends Model
{

    protected $fillable = [
        'advertisement_id',
        'business_type',
        'property_type',
        'property_type_custom',
        'price',
        'area',
        'rooms',
        'bathrooms',
        'parking',
        'neighborhood',
        'postal_code',
        'address',
        'ambient_type',
        'floor',
        'construction_year',
        'guest_capacity',
        'price_condominium',
        'price_urban_property_tax',
        'amenities',
        'coordinates',
    ];

    protected $casts = [
        'business_type' => BusinessType::class,
        'property_type' => PropertyType::class,
        'property_type_custom' => 'string',
        'price' => 'decimal:2',
        'area' => 'decimal:2',
        'rooms' => 'integer',
        'bathrooms' => 'integer',
        'parking' => 'integer',
        'neighborhood' => 'string',
        'postal_code' => 'string',
        'address' => 'string',
        'coordinates' => 'point',
        'ambient_type' => AmbientType::class,
        'floor' => 'integer',
        'construction_year' => 'integer',
        'guest_capacity' => 'integer',
        'price_condominium' => 'decimal:2',
        'price_urban_property_tax' => 'decimal:2',
        'amenities' => 'json',
        'advertisement_id' => 'integer'     
    ];
}

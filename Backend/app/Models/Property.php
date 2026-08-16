<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Model;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use App\Enum\Amenities;
use App\Enum\AmbientType;

class Property extends Model
{
    /**
     * AsEnumCollection::of() is a method call, which PHP rejects in a property
     * initializer, so the casts have to be declared from a method.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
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
            'amenities' => AsEnumCollection::of(Amenities::class),
            'advertisement_id' => 'integer'
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enum\BusinessType;
use App\Enum\PropertyType;
use App\Enum\Amenities;
use App\Enum\AmbientType;

class Property extends Model
{
    use HasFactory;

    protected $fillable = [
        'advertisement_id', 'business_type', 'property_type', 'property_type_custom',
        'price', 'area', 'rooms', 'bathrooms', 'parking', 'neighborhood',
        'postal_code', 'address', 'ambient_type', 'floor', 'construction_year',
        'guest_capacity', 'price_condominium', 'price_urban_property_tax', 'amenities', 'coordinates',
    ];

    /** Título, descrição e cidade do imóvel moram no anúncio. */
    public function advertisement(): BelongsTo
    {
        return $this->belongsTo(Advertisement::class);
    }

    /**
     * AsEnumCollection::of() is a method call, which PHP rejects in a property
     * initializer, so the casts have to be declared from a method.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'coordinates' => 'array',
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
            //'point' não é um cast do Laravel: declarado assim, qualquer leitura
            //de coordinates lançava InvalidCastException. A coluna segue no
            //banco, sem conversão, até existir geolocalização de verdade.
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

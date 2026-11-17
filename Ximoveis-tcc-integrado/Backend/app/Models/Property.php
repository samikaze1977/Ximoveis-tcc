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
use App\Enum\LocationPrecision;
use App\Services\LocationService;

class Property extends Model
{
    use HasFactory;

    protected $fillable = [
        'advertisement_id', 'business_type', 'property_type', 'property_type_custom',
        'price', 'area', 'rooms', 'bathrooms', 'parking', 'neighborhood',
        'postal_code', 'address', 'street', 'number', 'complement',
        'ambient_type', 'floor', 'construction_year',
        'guest_capacity', 'price_condominium', 'price_urban_property_tax', 'amenities',
        'latitude', 'longitude', 'location_precision', 'geocoded_at', 'location_pinned',
    ];

    /**
     * O endereço existe em duas formas: as partes (rua, número, complemento),
     * que o formulário e a geocodificação usam, e a linha única `address`,
     * que a busca por texto e a rota antiga /properties usam. Quem mudar uma
     * forma atualiza a outra aqui, antes de gravar.
     */
    protected static function booted(): void
    {
        static::saving(function (Property $property) {
            if ($property->isDirty(['street', 'number', 'complement'])) {
                $property->address = LocationService::composeAddress($property->street, $property->number, $property->complement);
            } elseif ($property->isDirty('address')) {
                [$property->street, $property->number, $property->complement] = $property->address === null
                    ? [null, null, null]
                    : LocationService::splitAddress($property->address);
            }
        });
    }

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
            //preenchidos pelo GeocodingService
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'location_precision' => LocationPrecision::class,
            'geocoded_at' => 'datetime',
            //true quando o anunciante pôs o ponto à mão no mapa do formulário
            'location_pinned' => 'boolean',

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

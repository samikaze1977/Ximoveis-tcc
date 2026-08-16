<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Advertisement extends Model
{
    use HasFactory;

    protected $guarded = [
        'id',
        'created_at',
        'updated_at',
        'status',
        'type'
    ];

    protected $casts = [
        'id' => 'integer',
        'created_by' => 'integer',
        'city_id' => 'integer',
        'title' => 'string',
        'description' => 'string',
        'status' => \App\Enum\AdvertisementStatus::class,
        'type' => \App\Enum\AdvertisementType::class,
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * O anúncio guarda o que é comum (título, descrição, cidade, status) e
     * delega o resto: um anúncio de imóvel tem property, um de serviço tem
     * service. O enum `type` diz qual dos dois esperar.
     */
    public function property(): HasOne
    {
        return $this->hasOne(Property::class);
    }

    public function service(): HasOne
    {
        return $this->hasOne(Service::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function medias(): HasMany
    {
        return $this->hasMany(Media::class)->orderBy('order');
    }
}

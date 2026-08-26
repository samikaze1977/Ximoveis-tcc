<?php

namespace App\Models;

use App\Enum\PriceType;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'advertisement_id',
        'created_by',
        'category',
        'price',
        'price_type',
        'price_type_custom'
    ];

    protected $casts = [
        'advertisement_id' => 'integer',
        'created_by',
        'category' => 'string',
        'price' => 'decimal:2',
        'price_type' => PriceType::class,
        'price_type_custom' => 'string'
    ];

}

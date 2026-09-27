<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'advertisement_id', 'category', 'price', 'price_type_custom', 'price_type',
    ];

    protected $casts = [
        'id' => 'integer',
        'advertisement_id' => 'integer',
        'category' => 'string',
        'price' => 'decimal:2',
        'price_type_custom' => 'string',
    ];

    /** Título, descrição e cidade do serviço moram no anúncio. */
    public function advertisement(): BelongsTo
    {
        return $this->belongsTo(Advertisement::class);
    }
}

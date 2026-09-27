<?php

namespace App\Models;

use App\Enum\MediaType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    use HasFactory;

    /** O pluralizador do Laravel resolveria "Media" como "media". */
    protected $table = 'medias';

    protected $fillable = [
        'advertisement_id', 'media_type', 'url', 'order',
    ];

    protected $casts = [
        'id' => 'integer',
        'advertisement_id' => 'integer',
        'media_type' => MediaType::class,
        'url' => 'string',
        'order' => 'integer',
    ];

    public function advertisement(): BelongsTo
    {
        return $this->belongsTo(Advertisement::class);
    }
}

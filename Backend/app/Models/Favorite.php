<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Vínculo entre uma conta e um anúncio salvo. A tabela guarda só o par e a
 * data — o que o usuário vê na lista de favoritos vem do anúncio.
 */
class Favorite extends Model
{
    protected $fillable = [
        'user_id',
        'advertisement_id',
    ];

    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'advertisement_id' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function advertisement(): BelongsTo
    {
        return $this->belongsTo(Advertisement::class);
    }
}

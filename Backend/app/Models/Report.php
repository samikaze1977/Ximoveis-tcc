<?php

namespace App\Models;

use App\Enum\ReportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Denúncia de um anúncio feita por uma conta.
 *
 * `status` fica fora de $fillable: toda denúncia nasce pendente por decisão do
 * servidor, e só a moderação a move adiante.
 */
class Report extends Model
{
    protected $fillable = [
        'user_id',
        'advertisement_id',
        'reason',
        'details',
    ];

    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'advertisement_id' => 'integer',
        'reason' => 'string',
        'details' => 'string',
        'status' => ReportStatus::class,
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

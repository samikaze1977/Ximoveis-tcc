<?php

namespace App\Models;

use App\Enum\ReportStatus;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    protected $fillable = [
        'user_id',
        'advertisement_id',
        'reason',
        'status'
    ];

    protected $casts = [
        'user_id' => 'integer',
        'advertisement_id' => 'integer',
        'reason' => 'string',
        'status' => ReportStatus::class
    ];
}

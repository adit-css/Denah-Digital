<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Room extends Model
{
    protected $fillable = [
        'map_id',
        'ai_batch_id',
        'name',
        'code',
        'floor',
        'function',
        'capacity',
        'x',
        'y',
        'width',
        'height',
        'description',
    ];

    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class);
    }
}
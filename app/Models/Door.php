<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Door extends Model
{
    protected $fillable = [
        'map_id',
        'room_id',
        'ai_batch_id',
        'x1',
        'y1',
        'x2',
        'y2',
        'type',
        'side',
        'width',
        'confidence',
        'reason',
        'is_manual',
        'design',
        'design_asset_id',
    ];

    protected $casts = [
        'x1' => 'float',
        'y1' => 'float',
        'x2' => 'float',
        'y2' => 'float',
        'width' => 'float',
        'confidence' => 'float',
        'is_manual' => 'boolean',
    ];

    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wall extends Model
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
        'confidence',
        'reason',
    ];

    protected $casts = [
        'x1' => 'float',
        'y1' => 'float',
        'x2' => 'float',
        'y2' => 'float',
        'confidence' => 'float',
    ];

    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function openings(): HasMany
    {
        return $this->hasMany(Opening::class);
    }
}
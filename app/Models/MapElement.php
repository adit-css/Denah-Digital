<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapElement extends Model
{
    protected $fillable = [
        'map_id',
        'room_id',
        'type',
        'name',
        'floor',
        'x',
        'y',
        'width',
        'height',
        'points',
        'rotation',
        'fill',
        'stroke',
        'stroke_width',
        'z_index',
        'metadata',
    ];

    protected $casts = [
        'points' => 'array',
        'metadata' => 'array',
        'rotation' => 'float',
        'stroke_width' => 'float',
        'x' => 'float',
        'y' => 'float',
        'width' => 'float',
        'height' => 'float',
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
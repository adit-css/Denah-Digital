<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Opening extends Model
{
    protected $fillable = [
        'map_id',
        'room_id',
        'wall_id',
        'x',
        'y',
        'width',
        'height',
        'x1',
        'y1',
        'x2',
        'y2',
        'type',
        'side',
        'swing',
        'confidence',
        'reason',
        'ai_batch_id',
        'design',
        'design_asset_id',
    ];

    protected function casts(): array
    {
        return [
            'x' => 'float',
            'y' => 'float',
            'width' => 'float',
            'height' => 'float',
            'x1' => 'float',
            'y1' => 'float',
            'x2' => 'float',
            'y2' => 'float',
            'confidence' => 'float',
        ];
    }

    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function wall(): BelongsTo
    {
        return $this->belongsTo(Wall::class);
    }
}

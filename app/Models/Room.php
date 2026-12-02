<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Door;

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
        'photo_path',
        'facilities',
        'label_visible',
        'requires_door',
        'custom_fields',
    ];

    protected function casts(): array
    {
        return [
            'label_visible' => 'boolean',
            'requires_door' => 'boolean',
            'facilities' => 'array',
            'custom_fields' => 'array',
        ];
    }

    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class);
    }

    public function mapElements(): HasMany
    {
        return $this->hasMany(MapElement::class);
    }

    public function walls(): HasMany
    {
        return $this->hasMany(Wall::class);
    }

    public function doors()
    {
        return $this->hasMany(Door::class);
    }

    public function openings(): HasMany
    {
        return $this->hasMany(Opening::class);
    }
}
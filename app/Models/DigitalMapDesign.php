<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DigitalMapDesign extends Model
{
    protected $fillable = [
        'map_id',
        'name',
        'path',
        'mime_type',
        'category',
    ];

    public function map(): BelongsTo
    {
        return $this->belongsTo(Map::class);
    }
}

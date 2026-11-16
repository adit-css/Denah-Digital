<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Door;
use App\Models\Opening;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Map extends Model
{
    protected $fillable = [
        'name',
        'year',
        'image',
        'is_active',
        'description',
        'digital_background_style',
        'digital_background_image',
        'digital_design_settings',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'digital_design_settings' => 'array',
    ];

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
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

    public function digitalDesigns(): HasMany
    {
        return $this->hasMany(DigitalMapDesign::class);
    }

}
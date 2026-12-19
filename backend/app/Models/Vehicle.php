<?php

namespace App\Models;

use App\Enums\FuelType;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $fillable = ['make', 'model', 'model_year', 'engine', 'trim', 'fuel_type'];

    protected function casts(): array
    {
        return ['model_year' => 'integer', 'fuel_type' => FuelType::class];
    }

    public function parts()
    {
        return $this->belongsToMany(Part::class, 'compatibilities')->withTimestamps();
    }
}

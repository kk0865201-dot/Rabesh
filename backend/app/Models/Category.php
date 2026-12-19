<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name'];

    /** Stored once in Arabic; English comes from lang/en.json. */
    public function translatedName(): string
    {
        return __($this->name);
    }

    public function parts()
    {
        return $this->hasMany(Part::class);
    }
}

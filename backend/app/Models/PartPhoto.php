<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PartPhoto extends Model
{
    protected $fillable = ['part_id', 'file_path'];

    /** Built from the address of the current request, so it works on the emulator too. */
    public function url(): string
    {
        return asset('storage/'.$this->file_path);
    }
}

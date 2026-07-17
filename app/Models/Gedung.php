<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Gedung extends Model
{
    protected $table = 'gedung';

    protected $guarded = [];

    public function ruang(): HasMany
    {
        return $this->hasMany(Ruang::class);
    }
}

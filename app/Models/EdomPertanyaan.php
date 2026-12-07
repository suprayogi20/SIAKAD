<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EdomPertanyaan extends Model
{
    protected $table = 'edom_pertanyaan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_aktif' => 'boolean'];
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(EdomJawaban::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisBiaya extends Model
{
    protected $table = 'jenis_biaya';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_aktif' => 'boolean'];
    }

    public function tarif(): HasMany
    {
        return $this->hasMany(Tarif::class);
    }
}

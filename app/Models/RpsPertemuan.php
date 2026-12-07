<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RpsPertemuan extends Model
{
    protected $table = 'rps_pertemuan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['bobot_penilaian' => 'decimal:2'];
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function cpmk(): BelongsTo
    {
        return $this->belongsTo(Cpmk::class);
    }
}

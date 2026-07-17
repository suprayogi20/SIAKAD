<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** AKM — Aktivitas Kuliah Mahasiswa; selalu hasil hitung, tidak diinput manual. */
class MahasiswaSemester extends Model
{
    protected $table = 'mahasiswa_semester';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'ips' => 'decimal:2',
            'ipk' => 'decimal:2',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }
}

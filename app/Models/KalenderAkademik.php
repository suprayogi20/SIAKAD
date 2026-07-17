<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KalenderAkademik extends Model
{
    protected $table = 'kalender_akademik';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'mulai' => 'datetime',
            'selesai' => 'datetime',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    /** Cek apakah suatu kegiatan (mis. 'krs') sedang berlangsung sekarang. */
    public function scopeSedangBerlangsung(Builder $query, string $kegiatan): Builder
    {
        return $query->where('kegiatan', $kegiatan)
            ->where('mulai', '<=', now())
            ->where('selesai', '>=', now());
    }
}

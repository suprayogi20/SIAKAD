<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KelasJadwal extends Model
{
    protected $table = 'kelas_jadwal';

    protected $guarded = [];

    public function kelasKuliah(): BelongsTo
    {
        return $this->belongsTo(KelasKuliah::class);
    }

    public function ruang(): BelongsTo
    {
        return $this->belongsTo(Ruang::class);
    }

    /** Cek tumpang-tindih waktu dengan jadwal lain di hari yang sama. */
    public function bentrokDengan(KelasJadwal $lain): bool
    {
        return $this->hari === $lain->hari
            && $this->jam_mulai < $lain->jam_selesai
            && $lain->jam_mulai < $this->jam_selesai;
    }
}

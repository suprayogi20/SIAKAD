<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class KelasKuliah extends Model
{
    use SoftDeletes;

    protected $table = 'kelas_kuliah';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_terkunci' => 'boolean'];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class);
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class);
    }

    public function dosen(): HasMany
    {
        return $this->hasMany(KelasDosen::class);
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(KelasJadwal::class);
    }

    public function komponenNilai(): HasMany
    {
        return $this->hasMany(KomponenNilai::class);
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(KrsDetail::class);
    }

    public function pertemuan(): HasMany
    {
        return $this->hasMany(Pertemuan::class);
    }

    public function jadwalUjian(): HasMany
    {
        return $this->hasMany(JadwalUjian::class);
    }

    public function getSisaKuotaAttribute(): int
    {
        return max(0, $this->kuota - $this->jumlah_peserta);
    }
}

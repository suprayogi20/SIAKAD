<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mahasiswa extends Model
{
    use Auditable, SoftDeletes;

    protected $table = 'mahasiswa';

    protected $guarded = [];

    /** NIK adalah data pribadi — jangan ikut terserialisasi default. */
    protected $hidden = ['nik'];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'tanggal_masuk' => 'date',
            'nik' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class);
    }

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(Kurikulum::class);
    }

    public function dosenPa(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_pa_id');
    }

    public function semester(): HasMany
    {
        return $this->hasMany(MahasiswaSemester::class);
    }

    public function statusLog(): HasMany
    {
        return $this->hasMany(MahasiswaStatusLog::class);
    }

    public function krs(): HasMany
    {
        return $this->hasMany(Krs::class);
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class);
    }

    public function yudisium(): HasOne
    {
        return $this->hasOne(Yudisium::class);
    }

    public function mbkmKegiatan(): HasMany
    {
        return $this->hasMany(MbkmKegiatan::class);
    }

    public function tracerStudy(): HasMany
    {
        return $this->hasMany(TracerStudy::class);
    }
}

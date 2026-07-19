<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TugasAkhir extends Model
{
    use Auditable;

    protected $table = 'tugas_akhir';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'jadwal_sidang' => 'datetime',
            'nilai_sidang' => 'decimal:2',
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

    public function pembimbing1(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'pembimbing1_id');
    }

    public function pembimbing2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'pembimbing2_id');
    }

    public function penguji1(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'penguji1_id');
    }

    public function penguji2(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'penguji2_id');
    }

    public function ruangSidang(): BelongsTo
    {
        return $this->belongsTo(Ruang::class, 'ruang_sidang_id');
    }

    public function bimbingan(): HasMany
    {
        return $this->hasMany(BimbinganLog::class)->orderBy('tanggal');
    }
}

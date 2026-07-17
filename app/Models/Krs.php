<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Krs extends Model
{
    use Auditable;

    protected $table = 'krs';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'diajukan_pada' => 'datetime',
            'disetujui_pada' => 'datetime',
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

    public function detail(): HasMany
    {
        return $this->hasMany(KrsDetail::class);
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'disetujui_oleh');
    }

    /** Total SKS mata kuliah aktif (tidak termasuk yang dibatalkan). */
    public function totalSks(): int
    {
        return (int) $this->detail()
            ->where('status', 'aktif')
            ->join('kelas_kuliah', 'kelas_kuliah.id', '=', 'krs_detail.kelas_kuliah_id')
            ->join('mata_kuliah', 'mata_kuliah.id', '=', 'kelas_kuliah.mata_kuliah_id')
            ->sum('mata_kuliah.sks_total');
    }
}

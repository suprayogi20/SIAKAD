<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Peserta kelas + nilai akhir. Kolom nilai_* hanya boleh ditulis oleh
 * service penilaian (hasil hitung komponen), bukan langsung dari controller.
 */
class KrsDetail extends Model
{
    use Auditable;

    protected $table = 'krs_detail';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'nilai_angka' => 'decimal:2',
            'nilai_mutu' => 'decimal:2',
            'nilai_terkunci' => 'boolean',
            'nilai_dikunci_pada' => 'datetime',
        ];
    }

    public function krs(): BelongsTo
    {
        return $this->belongsTo(Krs::class);
    }

    public function kelasKuliah(): BelongsTo
    {
        return $this->belongsTo(KelasKuliah::class);
    }

    public function nilaiKomponen(): HasMany
    {
        return $this->hasMany(NilaiKomponen::class);
    }
}

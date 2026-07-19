<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DokumenPengajuan extends Model
{
    use Auditable;

    protected $table = 'dokumen_pengajuan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['diproses_pada' => 'datetime'];
    }

    public const JENIS = [
        'aktif_kuliah' => 'Surat Keterangan Aktif Kuliah',
        'cuti' => 'Surat Keterangan Cuti Akademik',
        'keterangan_lulus' => 'Surat Keterangan Lulus',
        'pengantar_penelitian' => 'Surat Pengantar Penelitian',
        'lainnya' => 'Surat Lainnya',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $dokumen) {
            $dokumen->kode_verifikasi ??= strtoupper(Str::random(10));
        });
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function namaJenis(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }
}

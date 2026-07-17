<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AturanSks extends Model
{
    protected $table = 'aturan_sks';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'ips_min' => 'decimal:2',
            'ips_maks' => 'decimal:2',
        ];
    }

    /** Batas SKS maksimum untuk suatu IPS; aturan khusus prodi menang atas global. */
    public static function sksMaksUntuk(float $ips, ?int $programStudiId = null): int
    {
        $aturanProdi = $programStudiId
            ? static::where('program_studi_id', $programStudiId)
                ->where('ips_min', '<=', $ips)
                ->where('ips_maks', '>=', $ips)
                ->first()
            : null;

        $aturan = $aturanProdi ?? static::whereNull('program_studi_id')
            ->where('ips_min', '<=', $ips)
            ->where('ips_maks', '>=', $ips)
            ->first();

        return $aturan?->sks_maks ?? (int) Pengaturan::nilai('sks_baru_default', 20);
    }
}

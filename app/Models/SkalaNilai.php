<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkalaNilai extends Model
{
    use Auditable;

    protected $table = 'skala_nilai';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'nilai_min' => 'decimal:2',
            'nilai_maks' => 'decimal:2',
            'mutu' => 'decimal:2',
            'is_lulus' => 'boolean',
        ];
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class);
    }

    /**
     * Konversi nilai angka ke baris skala; skala khusus prodi menang
     * atas skala global (program_studi_id NULL).
     */
    public static function konversi(float $angka, ?int $programStudiId = null): ?self
    {
        $skalaProdi = $programStudiId
            ? static::where('program_studi_id', $programStudiId)
                ->where('nilai_min', '<=', $angka)
                ->where('nilai_maks', '>=', $angka)
                ->first()
            : null;

        return $skalaProdi ?? static::whereNull('program_studi_id')
            ->where('nilai_min', '<=', $angka)
            ->where('nilai_maks', '>=', $angka)
            ->first();
    }
}

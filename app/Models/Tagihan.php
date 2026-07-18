<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tagihan extends Model
{
    use Auditable;

    protected $table = 'tagihan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['jatuh_tempo' => 'date'];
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
        return $this->hasMany(TagihanDetail::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function totalDibayar(): int
    {
        return (int) $this->pembayaran()->sum('nominal');
    }

    public function sisa(): int
    {
        return max(0, (int) $this->total - $this->totalDibayar());
    }

    /** Apakah mahasiswa punya tunggakan (tagihan belum lunas) pada periode ini. */
    public static function adaTunggakan(int $mahasiswaId, int $periodeId): bool
    {
        return static::where('mahasiswa_id', $mahasiswaId)
            ->where('periode_id', $periodeId)
            ->whereIn('status', ['belum_bayar', 'sebagian'])
            ->exists();
    }
}

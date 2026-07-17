<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dosen extends Model
{
    use Auditable, SoftDeletes;

    protected $table = 'dosen';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'is_aktif' => 'boolean',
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

    public function kelasDiampu(): HasMany
    {
        return $this->hasMany(KelasDosen::class);
    }

    public function mahasiswaWali(): HasMany
    {
        return $this->hasMany(Mahasiswa::class, 'dosen_pa_id');
    }

    public function getNamaLengkapAttribute(): string
    {
        return trim(implode(' ', array_filter([
            $this->gelar_depan,
            $this->nama,
        ])).($this->gelar_belakang ? ', '.$this->gelar_belakang : ''));
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pengumuman extends Model
{
    protected $table = 'pengumuman';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'berlaku_sampai' => 'date',
            'is_aktif' => 'boolean',
        ];
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class);
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** Pengumuman aktif & relevan (peran & prodi) untuk seorang pengguna. */
    public function scopeUntukPengguna(Builder $query, User $user): Builder
    {
        return $query->where('is_aktif', true)
            ->where(fn ($q) => $q->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai', '>=', now()))
            ->where(fn ($q) => $q->whereNull('target_role')->orWhereIn('target_role', $user->getRoleNames()))
            ->where(fn ($q) => $q->whereNull('program_studi_id')->orWhere('program_studi_id', $user->program_studi_id));
    }

    /** Kumpulan pengguna yang jadi sasaran notifikasi saat pengumuman ini dipublikasikan. */
    public function audiens(): Builder
    {
        return User::query()
            ->where('is_aktif', true)
            ->when($this->target_role, fn ($q, $peran) => $q->role($peran))
            ->when($this->program_studi_id, fn ($q, $id) => $q->where('program_studi_id', $id));
    }
}

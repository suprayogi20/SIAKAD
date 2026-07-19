<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, TwoFactorAuthenticatable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'is_aktif',
        'program_studi_id',
        'fakultas_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_aktif' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class);
    }

    public function dosen(): HasOne
    {
        return $this->hasOne(Dosen::class);
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class);
    }

    public function fakultas(): BelongsTo
    {
        return $this->belongsTo(Fakultas::class);
    }

    /**
     * Daftar id prodi yang boleh diakses pengguna ini.
     * NULL = tanpa batas (lihat semua prodi); [] = tidak ada (kaprodi/dekan
     * yang cakupannya belum di-set melihat kosong, memaksa admin mengatur).
     *
     * @return array<int>|null
     */
    public function cakupanProdiIds(): ?array
    {
        // Peran lintas-unit melihat seluruh prodi
        if ($this->hasAnyRole(['admin', 'baak', 'operator_pddikti', 'pimpinan'])) {
            return null;
        }

        // Dekan: seluruh prodi di fakultasnya
        if ($this->fakultas_id) {
            return ProgramStudi::where('fakultas_id', $this->fakultas_id)->pluck('id')->all();
        }

        // Kaprodi: prodinya sendiri
        if ($this->program_studi_id) {
            return [$this->program_studi_id];
        }

        return [];
    }

    /** Apakah pengguna dibatasi cakupannya (kaprodi/dekan). */
    public function terbatasCakupan(): bool
    {
        return $this->cakupanProdiIds() !== null;
    }
}

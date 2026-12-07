<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Fakultas extends Model
{
    use SoftDeletes;

    protected $table = 'fakultas';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_aktif' => 'boolean'];
    }

    public function programStudi(): HasMany
    {
        return $this->hasMany(ProgramStudi::class);
    }

    public function dosen(): HasManyThrough
    {
        return $this->hasManyThrough(Dosen::class, ProgramStudi::class);
    }

    public function mahasiswa(): HasManyThrough
    {
        return $this->hasManyThrough(Mahasiswa::class, ProgramStudi::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MataKuliah extends Model
{
    use SoftDeletes;

    protected $table = 'mata_kuliah';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_aktif' => 'boolean'];
    }

    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(Kurikulum::class);
    }

    public function prasyarat(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'mata_kuliah_prasyarat',
            'mata_kuliah_id',
            'prasyarat_id'
        )->withPivot(['jenis', 'nilai_minimal']);
    }

    public function ekuivalensi(): BelongsToMany
    {
        return $this->belongsToMany(
            self::class,
            'mata_kuliah_ekuivalensi',
            'mata_kuliah_id',
            'ekuivalen_id'
        );
    }

    public function kelasKuliah(): HasMany
    {
        return $this->hasMany(KelasKuliah::class);
    }

    public function cpmk(): HasMany
    {
        return $this->hasMany(Cpmk::class);
    }

    public function rps(): HasMany
    {
        return $this->hasMany(RpsPertemuan::class)->orderBy('pertemuan_ke');
    }
}

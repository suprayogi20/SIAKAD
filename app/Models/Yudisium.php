<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Yudisium extends Model
{
    use Auditable;

    protected $table = 'yudisium';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'ipk_final' => 'decimal:2',
            'tanggal_yudisium' => 'date',
            'tanggal_wisuda' => 'date',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class);
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(Periode::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EdomJawaban extends Model
{
    protected $table = 'edom_jawaban';

    protected $guarded = [];

    public function pengisian(): BelongsTo
    {
        return $this->belongsTo(EdomPengisian::class, 'edom_pengisian_id');
    }

    public function pertanyaan(): BelongsTo
    {
        return $this->belongsTo(EdomPertanyaan::class, 'edom_pertanyaan_id');
    }
}

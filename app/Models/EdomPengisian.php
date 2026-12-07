<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EdomPengisian extends Model
{
    protected $table = 'edom_pengisian';

    protected $guarded = [];

    public function krsDetail(): BelongsTo
    {
        return $this->belongsTo(KrsDetail::class);
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(EdomJawaban::class);
    }
}

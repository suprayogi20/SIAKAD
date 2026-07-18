<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TagihanDetail extends Model
{
    protected $table = 'tagihan_detail';

    protected $guarded = [];

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class);
    }

    public function jenisBiaya(): BelongsTo
    {
        return $this->belongsTo(JenisBiaya::class);
    }
}

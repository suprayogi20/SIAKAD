<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tarif extends Model
{
    use Auditable;

    protected $table = 'tarif';

    protected $guarded = [];

    public function jenisBiaya(): BelongsTo
    {
        return $this->belongsTo(JenisBiaya::class);
    }

    public function programStudi(): BelongsTo
    {
        return $this->belongsTo(ProgramStudi::class);
    }
}

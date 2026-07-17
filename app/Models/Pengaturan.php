<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    use Auditable;

    protected $table = 'pengaturan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    /** Ambil nilai pengaturan berdasarkan key, dengan cache per-request. */
    public static function nilai(string $key, mixed $default = null): mixed
    {
        static $cache = [];

        if (! array_key_exists($key, $cache)) {
            $cache[$key] = static::where('key', $key)->first()?->value;
        }

        return $cache[$key] ?? $default;
    }
}

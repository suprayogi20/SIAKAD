<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat create/update/delete model ke audit_logs (append-only).
 * Pasang di model yang datanya sensitif: mahasiswa, KRS, nilai, konfigurasi.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $model) {
            static::tulisAudit('create', $model, null, $model->getAttributes());
        });

        static::updated(function (Model $model) {
            $perubahan = $model->getChanges();
            $lama = array_intersect_key($model->getOriginal(), $perubahan);
            static::tulisAudit('update', $model, $lama, $perubahan);
        });

        static::deleted(function (Model $model) {
            static::tulisAudit('delete', $model, $model->getOriginal(), null);
        });
    }

    protected static function tulisAudit(string $aksi, Model $model, ?array $lama, ?array $baru): void
    {
        $sembunyikan = array_flip($model->getHidden());

        AuditLog::create([
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'tabel' => $model->getTable(),
            'record_id' => $model->getKey(),
            'data_lama' => $lama ? array_diff_key($lama, $sembunyikan) : null,
            'data_baru' => $baru ? array_diff_key($baru, $sembunyikan) : null,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }
}

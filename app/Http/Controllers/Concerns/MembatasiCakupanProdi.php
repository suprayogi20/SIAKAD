<?php

namespace App\Http\Controllers\Concerns;

use App\Models\ProgramStudi;
use Illuminate\Database\Eloquent\Builder;

/**
 * Membatasi data ke prodi yang menjadi cakupan pengguna (kaprodi → prodinya,
 * dekan → prodi di fakultasnya, admin/BAAK → semua).
 */
trait MembatasiCakupanProdi
{
    /** Daftar prodi yang boleh dipilih/dilihat pengguna aktif. */
    protected function prodiCakupan()
    {
        $ids = auth()->user()->cakupanProdiIds();

        return ProgramStudi::where('is_aktif', true)
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('nama')
            ->get();
    }

    /** Terapkan batas cakupan prodi pada kolom program_studi_id langsung. */
    protected function batasiProdi(Builder $query, string $kolom = 'program_studi_id'): Builder
    {
        $ids = auth()->user()->cakupanProdiIds();

        return $query->when($ids !== null, fn ($q) => $q->whereIn($kolom, $ids));
    }

    /** Terapkan batas cakupan lewat relasi (mis. mahasiswa/kurikulum). */
    protected function batasiProdiRelasi(Builder $query, string $relasi, string $kolom = 'program_studi_id'): Builder
    {
        $ids = auth()->user()->cakupanProdiIds();

        return $query->when($ids !== null, fn ($q) => $q->whereHas($relasi, fn ($w) => $w->whereIn($kolom, $ids)));
    }

    /** Tolak aksi tulis bila prodi di luar cakupan pengguna. */
    protected function pastikanBolehProdi(?int $programStudiId): void
    {
        $ids = auth()->user()->cakupanProdiIds();

        abort_if(
            $ids !== null && ($programStudiId === null || ! in_array($programStudiId, $ids, true)),
            403,
            'Anda tidak berwenang atas program studi tersebut.'
        );
    }
}

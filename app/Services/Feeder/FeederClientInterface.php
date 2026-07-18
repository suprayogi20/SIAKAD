<?php

namespace App\Services\Feeder;

interface FeederClientInterface
{
    /** Uji koneksi + autentikasi. Mengembalikan info singkat bila sukses. */
    public function tesKoneksi(): string;

    /**
     * Panggil satu action web service Neo Feeder.
     *
     * @param  array  $data  payload ("record", "key", "filter", dsb.)
     * @return array respons "data" dari Feeder
     *
     * @throws FeederException bila error_code != 0 / koneksi gagal
     */
    public function act(string $aksi, array $data = []): array;
}

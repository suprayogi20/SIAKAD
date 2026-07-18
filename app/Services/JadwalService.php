<?php

namespace App\Services;

use App\Models\KelasJadwal;
use App\Models\KelasKuliah;
use App\Models\Ruang;

class JadwalService
{
    /**
     * Cari konflik jadwal untuk slot baru pada suatu kelas.
     * Memeriksa: bentrok ruang, bentrok dosen pengampu, dan kapasitas ruang.
     *
     * @return string[] daftar pesan konflik; kosong = aman
     */
    public function cekBentrok(
        KelasKuliah $kelas,
        int $hari,
        string $jamMulai,
        string $jamSelesai,
        ?int $ruangId,
        ?int $abaikanJadwalId = null,
    ): array {
        $konflik = [];

        $dosenIds = $kelas->dosen()->pluck('dosen_id');

        $jadwalLain = KelasJadwal::query()
            ->with(['kelasKuliah.mataKuliah', 'kelasKuliah.dosen.dosen', 'ruang'])
            ->where('hari', $hari)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->when($abaikanJadwalId, fn ($q) => $q->where('id', '!=', $abaikanJadwalId))
            ->whereHas('kelasKuliah', fn ($q) => $q->where('periode_id', $kelas->periode_id))
            ->get();

        foreach ($jadwalLain as $jadwal) {
            $kelasLain = $jadwal->kelasKuliah;
            $label = $kelasLain->mataKuliah->kode.' kelas '.$kelasLain->nama
                ." ({$jadwal->jam_mulai}–{$jadwal->jam_selesai})";

            if ($ruangId && $jadwal->ruang_id === $ruangId) {
                $konflik[] = "Bentrok ruang: {$jadwal->ruang->kode} sudah dipakai {$label}.";
            }

            $dosenBentrok = $kelasLain->dosen->pluck('dosen_id')->intersect($dosenIds);
            foreach ($dosenBentrok as $dosenId) {
                $dosen = $kelasLain->dosen->firstWhere('dosen_id', $dosenId)?->dosen;
                $konflik[] = 'Bentrok dosen: '.($dosen?->nama ?? 'dosen')." sudah mengajar {$label}.";
            }
        }

        if ($ruangId) {
            $ruang = Ruang::find($ruangId);
            if ($ruang && $kelas->kuota > $ruang->kapasitas) {
                $konflik[] = "Kapasitas ruang {$ruang->kode} ({$ruang->kapasitas}) lebih kecil dari kuota kelas ({$kelas->kuota}).";
            }
        }

        return $konflik;
    }
}

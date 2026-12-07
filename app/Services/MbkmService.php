<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\KelasKuliah;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\MbkmKegiatan;
use Illuminate\Support\Facades\DB;

class MbkmService
{
    public function __construct(private KrsService $krsService, private NilaiService $nilaiService) {}

    public function ajukan(Mahasiswa $mahasiswa, array $data): MbkmKegiatan
    {
        return $mahasiswa->mbkmKegiatan()->create($data + ['status' => 'diajukan']);
    }

    public function setujui(MbkmKegiatan $kegiatan, ?Dosen $pembimbing, ?string $catatan): void
    {
        if ($kegiatan->status !== 'diajukan') {
            throw new MbkmException('Hanya kegiatan berstatus diajukan yang bisa disetujui.');
        }

        $kegiatan->update([
            'status' => 'disetujui',
            'dosen_pembimbing_id' => $pembimbing?->id ?? $kegiatan->dosen_pembimbing_id,
            'catatan_pembimbing' => $catatan,
        ]);
    }

    public function tolak(MbkmKegiatan $kegiatan, string $catatan): void
    {
        if ($kegiatan->status !== 'diajukan') {
            throw new MbkmException('Hanya kegiatan berstatus diajukan yang bisa ditolak.');
        }

        $kegiatan->update(['status' => 'ditolak', 'catatan_pembimbing' => $catatan]);
    }

    public function batalkan(MbkmKegiatan $kegiatan): void
    {
        if (in_array($kegiatan->status, ['selesai', 'dibatalkan'], true)) {
            throw new MbkmException('Kegiatan yang sudah selesai/dibatalkan tidak bisa dibatalkan lagi.');
        }

        $kegiatan->update(['status' => 'dibatalkan']);
    }

    /**
     * Finalisasi konversi SKS: buat kelas + KRS + nilai seperti MK biasa
     * supaya otomatis ikut alur AKM/transkrip/Feeder yang sudah ada.
     */
    public function selesaikanDanKonversi(MbkmKegiatan $kegiatan, MataKuliah $mataKuliah, string $nilaiStatus): void
    {
        if ($kegiatan->status !== 'disetujui') {
            throw new MbkmException('Hanya kegiatan berstatus disetujui yang bisa dikonversi.');
        }

        if ($mataKuliah->metode_penilaian !== 'lulus_gagal') {
            throw new MbkmException('Mata kuliah konversi MBKM harus bermetode penilaian lulus/tidak lulus.');
        }

        DB::transaction(function () use ($kegiatan, $mataKuliah, $nilaiStatus) {
            $mahasiswa = $kegiatan->mahasiswa;
            $periode = $kegiatan->periode;

            $kelas = KelasKuliah::firstOrCreate(
                ['periode_id' => $periode->id, 'mata_kuliah_id' => $mataKuliah->id, 'nama' => 'MBKM-'.$kegiatan->id],
                ['program_studi_id' => $mahasiswa->program_studi_id, 'kuota' => 1, 'jumlah_peserta' => 0, 'mode_kuliah' => 'campuran']
            );

            $krs = $this->krsService->bukaKrs($mahasiswa, $periode);
            if ($krs->status === 'draft') {
                $krs->update(['status' => 'disetujui', 'disetujui_pada' => now()]);
            }

            $detail = $krs->detail()->firstOrCreate(
                ['kelas_kuliah_id' => $kelas->id],
                ['status' => 'aktif']
            );
            $detail->update(['status' => 'aktif', 'nilai_status' => $nilaiStatus, 'nilai_terkunci' => false]);

            if ($detail->wasRecentlyCreated) {
                $kelas->increment('jumlah_peserta');
            }

            $kegiatan->update([
                'status' => 'selesai',
                'mata_kuliah_konversi_id' => $mataKuliah->id,
                'nilai_status' => $nilaiStatus,
                'krs_detail_id' => $detail->id,
            ]);

            $this->nilaiService->hitungAkm($mahasiswa, $periode);
        });
    }
}

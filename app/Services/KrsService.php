<?php

namespace App\Services;

use App\Models\AturanSks;
use App\Models\KalenderAkademik;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Mahasiswa;
use App\Models\Pengaturan;
use App\Models\Periode;
use App\Models\SkalaNilai;
use App\Models\Tagihan;
use Illuminate\Support\Facades\DB;

class KrsService
{
    /** Apakah masa pengisian/perubahan KRS periode ini sedang berlangsung. */
    public function masaKrsBerlangsung(Periode $periode): bool
    {
        return KalenderAkademik::where('periode_id', $periode->id)
            ->whereIn('kegiatan', ['krs', 'perubahan_krs'])
            ->where('mulai', '<=', now())
            ->where('selesai', '>=', now())
            ->exists();
    }

    /** Ambil KRS mahasiswa pada periode ini, buat bila belum ada (bekukan batas SKS). */
    public function bukaKrs(Mahasiswa $mahasiswa, Periode $periode): Krs
    {
        return Krs::firstOrCreate(
            ['mahasiswa_id' => $mahasiswa->id, 'periode_id' => $periode->id],
            ['status' => 'draft', 'sks_maks' => $this->hitungSksMaks($mahasiswa)]
        );
    }

    /** Batas SKS: dari IPS semester terakhir; mahasiswa baru memakai paket default. */
    public function hitungSksMaks(Mahasiswa $mahasiswa): int
    {
        $akmTerakhir = $mahasiswa->semester()
            ->orderByDesc('periode_id')
            ->first();

        if (! $akmTerakhir) {
            return (int) Pengaturan::nilai('sks_baru_default', 20);
        }

        return AturanSks::sksMaksUntuk((float) $akmTerakhir->ips, $mahasiswa->program_studi_id);
    }

    /** Ambil satu kelas ke dalam KRS. Melempar KrsException bila tidak valid. */
    public function ambilKelas(Krs $krs, int $kelasKuliahId): void
    {
        $mahasiswa = $krs->mahasiswa;

        if (! in_array($krs->status, ['draft', 'revisi'], true)) {
            throw new KrsException('KRS sudah diajukan/disetujui dan tidak bisa diubah.');
        }
        if ($mahasiswa->status !== 'aktif') {
            throw new KrsException('Status mahasiswa bukan aktif.');
        }
        if (! $this->masaKrsBerlangsung($krs->periode)) {
            throw new KrsException('Di luar masa pengisian/perubahan KRS.');
        }
        $this->pastikanTidakMenunggak($krs);

        DB::transaction(function () use ($krs, $kelasKuliahId, $mahasiswa) {
            // Kunci baris kelas: kuota aman dari race condition saat KRS serentak
            $kelas = KelasKuliah::with(['mataKuliah.prasyarat', 'jadwal'])
                ->lockForUpdate()
                ->findOrFail($kelasKuliahId);

            if ($kelas->periode_id !== $krs->periode_id) {
                throw new KrsException('Kelas bukan milik periode KRS ini.');
            }
            if ($kelas->is_terkunci) {
                throw new KrsException('Kelas sudah dikunci.');
            }

            $mk = $kelas->mataKuliah;

            if ($mk->kurikulum_id !== $mahasiswa->kurikulum_id) {
                throw new KrsException("Mata kuliah {$mk->kode} bukan bagian dari kurikulum Anda.");
            }

            $detailAktif = $krs->detail()->where('status', 'aktif')
                ->with('kelasKuliah.mataKuliah', 'kelasKuliah.jadwal')->get();

            if ($detailAktif->contains(fn ($d) => $d->kelas_kuliah_id === $kelas->id)) {
                throw new KrsException('Kelas ini sudah ada di KRS Anda.');
            }
            if ($detailAktif->contains(fn ($d) => $d->kelasKuliah->mata_kuliah_id === $mk->id)) {
                throw new KrsException("Mata kuliah {$mk->kode} sudah diambil di kelas lain.");
            }

            // Batas SKS
            $totalSks = $detailAktif->sum(fn ($d) => $d->kelasKuliah->mataKuliah->sks_total);
            if ($totalSks + $mk->sks_total > $krs->sks_maks) {
                throw new KrsException("Melebihi batas SKS: {$totalSks}+{$mk->sks_total} > {$krs->sks_maks}.");
            }

            // Prasyarat
            foreach ($mk->prasyarat as $prasyarat) {
                $this->pastikanPrasyaratTerpenuhi($mahasiswa, $krs, $detailAktif, $prasyarat);
            }

            // Bentrok jadwal dengan kelas yang sudah diambil
            foreach ($kelas->jadwal as $jadwalBaru) {
                foreach ($detailAktif as $d) {
                    foreach ($d->kelasKuliah->jadwal as $jadwalLama) {
                        if ($jadwalBaru->bentrokDengan($jadwalLama)) {
                            throw new KrsException(
                                "Jadwal bentrok dengan {$d->kelasKuliah->mataKuliah->kode} kelas {$d->kelasKuliah->nama}."
                            );
                        }
                    }
                }
            }

            // Kuota (di dalam lock)
            if ($kelas->jumlah_peserta >= $kelas->kuota) {
                throw new KrsException("Kuota kelas {$mk->kode} {$kelas->nama} sudah penuh.");
            }

            $krs->detail()->create(['kelas_kuliah_id' => $kelas->id, 'status' => 'aktif']);
            $kelas->increment('jumlah_peserta');
        });
    }

    /** Blokir KRS bila ada tagihan belum lunas (bila pengaturan aktif). */
    private function pastikanTidakMenunggak(Krs $krs): void
    {
        if (! (bool) Pengaturan::nilai('krs_blokir_jika_belum_lunas', true)) {
            return;
        }

        if (Tagihan::adaTunggakan($krs->mahasiswa_id, $krs->periode_id)) {
            throw new KrsException('Tagihan semester ini belum lunas — selesaikan pembayaran untuk mengisi KRS.');
        }
    }

    private function pastikanPrasyaratTerpenuhi(Mahasiswa $mahasiswa, Krs $krs, $detailAktif, $prasyarat): void
    {
        $jenis = $prasyarat->pivot->jenis;
        $label = "{$prasyarat->kode} {$prasyarat->nama}";

        // "bersamaan": cukup sedang diambil pada KRS ini, atau sudah pernah lulus
        if ($jenis === 'bersamaan') {
            $sedangDiambil = $detailAktif->contains(fn ($d) => $d->kelasKuliah->mata_kuliah_id === $prasyarat->id);
            if ($sedangDiambil || $this->pernahLulus($mahasiswa, $prasyarat->id)) {
                return;
            }
            throw new KrsException("Prasyarat: {$label} harus diambil bersamaan atau sudah lulus.");
        }

        if ($jenis === 'pernah_ambil') {
            if (! $this->pernahAmbil($mahasiswa, $prasyarat->id)) {
                throw new KrsException("Prasyarat: Anda belum pernah mengambil {$label}.");
            }

            return;
        }

        // jenis "lulus" (+ nilai minimal bila ditentukan)
        if (! $this->pernahLulus($mahasiswa, $prasyarat->id, $prasyarat->pivot->nilai_minimal)) {
            $minimal = $prasyarat->pivot->nilai_minimal ? " (minimal {$prasyarat->pivot->nilai_minimal})" : '';
            throw new KrsException("Prasyarat: Anda belum lulus {$label}{$minimal}.");
        }
    }

    private function riwayat(Mahasiswa $mahasiswa, int $mataKuliahId)
    {
        return KrsDetail::query()
            ->where('status', 'aktif')
            ->whereHas('krs', fn ($q) => $q->where('mahasiswa_id', $mahasiswa->id))
            ->whereHas('kelasKuliah', fn ($q) => $q->where('mata_kuliah_id', $mataKuliahId));
    }

    private function pernahAmbil(Mahasiswa $mahasiswa, int $mataKuliahId): bool
    {
        return $this->riwayat($mahasiswa, $mataKuliahId)->exists();
    }

    private function pernahLulus(Mahasiswa $mahasiswa, int $mataKuliahId, ?string $nilaiMinimal = null): bool
    {
        $riwayat = $this->riwayat($mahasiswa, $mataKuliahId)
            ->where(fn ($q) => $q->whereNotNull('nilai_huruf')->orWhere('nilai_status', 'lulus'))
            ->get();

        if ($riwayat->isEmpty()) {
            return false;
        }

        $mutuMinimal = 0.0;
        if ($nilaiMinimal) {
            $mutuMinimal = (float) (SkalaNilai::whereNull('program_studi_id')
                ->where('huruf', $nilaiMinimal)->value('mutu') ?? 0);
        }

        return $riwayat->contains(function ($d) use ($mutuMinimal, $mahasiswa) {
            if ($d->nilai_status === 'lulus') {
                return true;
            }

            $skala = SkalaNilai::where('huruf', $d->nilai_huruf)
                ->where(fn ($q) => $q->where('program_studi_id', $mahasiswa->program_studi_id)
                    ->orWhereNull('program_studi_id'))
                ->orderByRaw('program_studi_id IS NULL') // skala prodi menang
                ->first();

            return $skala?->is_lulus && (float) $skala->mutu >= $mutuMinimal;
        });
    }

    public function batalkanKelas(Krs $krs, KrsDetail $detail): void
    {
        if (! in_array($krs->status, ['draft', 'revisi'], true)) {
            throw new KrsException('KRS sudah diajukan/disetujui dan tidak bisa diubah.');
        }
        if (! $this->masaKrsBerlangsung($krs->periode)) {
            throw new KrsException('Di luar masa pengisian/perubahan KRS.');
        }
        if ($detail->krs_id !== $krs->id) {
            throw new KrsException('Data tidak ditemukan pada KRS Anda.');
        }

        DB::transaction(function () use ($detail) {
            $kelas = KelasKuliah::lockForUpdate()->find($detail->kelas_kuliah_id);
            $detail->delete();
            if ($kelas && $kelas->jumlah_peserta > 0) {
                $kelas->decrement('jumlah_peserta');
            }
        });
    }

    public function ajukan(Krs $krs): void
    {
        if (! in_array($krs->status, ['draft', 'revisi'], true)) {
            throw new KrsException('KRS sudah diajukan atau disetujui.');
        }
        if (! $krs->detail()->where('status', 'aktif')->exists()) {
            throw new KrsException('KRS masih kosong — ambil minimal satu mata kuliah.');
        }
        if (! $this->masaKrsBerlangsung($krs->periode)) {
            throw new KrsException('Di luar masa pengisian/perubahan KRS.');
        }
        $this->pastikanTidakMenunggak($krs);

        $wajibPa = (bool) Pengaturan::nilai('krs_wajib_persetujuan_pa', true);

        $krs->update($wajibPa
            ? ['status' => 'diajukan', 'diajukan_pada' => now()]
            : ['status' => 'disetujui', 'diajukan_pada' => now(), 'disetujui_pada' => now()]);
    }
}

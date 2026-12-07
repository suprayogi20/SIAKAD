<?php

namespace App\Services;

use App\Models\KalenderAkademik;
use App\Models\KelasKuliah;
use App\Models\Mahasiswa;
use App\Models\MahasiswaSemester;
use App\Models\Periode;
use App\Models\SkalaNilai;
use Illuminate\Support\Facades\DB;

class NilaiService
{
    /**
     * Masa input nilai: bila periode punya agenda `input_nilai`, harus sedang
     * berlangsung; tanpa agenda dianggap terbuka (fleksibel untuk transisi).
     */
    public function masaInputNilai(Periode $periode): bool
    {
        $agenda = KalenderAkademik::where('periode_id', $periode->id)
            ->where('kegiatan', 'input_nilai');

        if (! $agenda->exists()) {
            return true;
        }

        return $agenda->where('mulai', '<=', now())->where('selesai', '>=', now())->exists();
    }

    /** Simpan/perbarui komponen penilaian kelas — total bobot wajib 100. */
    public function simpanKomponen(KelasKuliah $kelas, array $daftarKomponen): void
    {
        $totalBobot = collect($daftarKomponen)->sum('bobot');
        if (round((float) $totalBobot, 2) !== 100.0) {
            throw new NilaiException("Total bobot komponen harus 100% (sekarang {$totalBobot}%).");
        }

        if ($kelas->peserta()->where('nilai_terkunci', true)->exists()) {
            throw new NilaiException('Nilai kelas ini sudah dikunci — komponen tidak bisa diubah.');
        }

        DB::transaction(function () use ($kelas, $daftarKomponen) {
            $namaBaru = collect($daftarKomponen)->pluck('nama');
            $kelas->komponenNilai()->whereNotIn('nama', $namaBaru)->delete();

            foreach ($daftarKomponen as $urutan => $komponen) {
                $kelas->komponenNilai()->updateOrCreate(
                    ['nama' => $komponen['nama']],
                    ['bobot' => $komponen['bobot'], 'urutan' => $urutan + 1, 'cpmk_id' => $komponen['cpmk_id'] ?? null]
                );
            }
        });
    }

    /**
     * Hitung nilai akhir seluruh peserta: rata-rata tertimbang komponen →
     * konversi skala; MK bermetode lulus_gagal memakai nilai_status manual.
     */
    public function publikasikanNilai(KelasKuliah $kelas): int
    {
        if (! $this->masaInputNilai($kelas->periode)) {
            throw new NilaiException('Di luar masa input nilai.');
        }

        $kelas->load(['mataKuliah', 'komponenNilai']);

        if ($kelas->mataKuliah->metode_penilaian === 'huruf' && $kelas->komponenNilai->isEmpty()) {
            throw new NilaiException('Tentukan komponen penilaian terlebih dahulu.');
        }

        $peserta = $kelas->peserta()->where('status', 'aktif')
            ->where('nilai_terkunci', false)
            ->with(['nilaiKomponen', 'krs.mahasiswa'])
            ->get();

        $jumlah = 0;

        DB::transaction(function () use ($kelas, $peserta, &$jumlah) {
            foreach ($peserta as $detail) {
                if ($kelas->mataKuliah->metode_penilaian === 'lulus_gagal') {
                    continue; // nilai_status diisi manual per mahasiswa
                }

                $angka = 0.0;
                foreach ($kelas->komponenNilai as $komponen) {
                    $skor = $detail->nilaiKomponen->firstWhere('komponen_nilai_id', $komponen->id)?->nilai ?? 0;
                    $angka += (float) $skor * (float) $komponen->bobot / 100;
                }
                $angka = round($angka, 2);

                $skala = SkalaNilai::konversi($angka, $detail->krs->mahasiswa->program_studi_id);

                $detail->update([
                    'nilai_angka' => $angka,
                    'nilai_huruf' => $skala?->huruf,
                    'nilai_mutu' => $skala?->mutu,
                    'nilai_status' => $skala?->is_lulus ? 'lulus' : 'tidak_lulus',
                ]);
                $jumlah++;
            }
        });

        // Perbarui AKM (IPS/IPK) setiap peserta
        foreach ($peserta as $detail) {
            $this->hitungAkm($detail->krs->mahasiswa, $kelas->periode);
        }

        return $jumlah;
    }

    /** Set status lulus/tidak_lulus untuk MK bermetode lulus_gagal. */
    public function simpanStatusLulus(KelasKuliah $kelas, array $statusPerDetail): void
    {
        DB::transaction(function () use ($kelas, $statusPerDetail) {
            foreach ($statusPerDetail as $detailId => $status) {
                if (! in_array($status, ['lulus', 'tidak_lulus'], true)) {
                    continue;
                }
                $kelas->peserta()
                    ->whereKey($detailId)
                    ->where('nilai_terkunci', false)
                    ->update(['nilai_status' => $status, 'nilai_angka' => null, 'nilai_huruf' => null, 'nilai_mutu' => null]);
            }
        });

        foreach ($kelas->peserta()->whereIn('id', array_keys($statusPerDetail))->with('krs.mahasiswa')->get() as $detail) {
            $this->hitungAkm($detail->krs->mahasiswa, $kelas->periode);
        }
    }

    /**
     * Hitung ulang AKM (aktivitas kuliah mahasiswa) satu periode:
     * IPS periode itu + SKS/IPK kumulatif (nilai terbaik per MK unik).
     */
    public function hitungAkm(Mahasiswa $mahasiswa, Periode $periode): MahasiswaSemester
    {
        $semuaDetail = $mahasiswa->krs()
            ->with(['periode', 'detail' => fn ($q) => $q->where('status', 'aktif'),
                'detail.kelasKuliah.mataKuliah'])
            ->get()
            ->flatMap(fn ($krs) => $krs->detail->map(fn ($d) => (object) [
                'periode_id' => $krs->periode_id,
                'mk' => $d->kelasKuliah->mataKuliah,
                'mutu' => $d->nilai_mutu !== null ? (float) $d->nilai_mutu : null,
                'lulus' => $d->nilai_status === 'lulus',
                'bernilai' => $d->nilai_huruf !== null || $d->nilai_status !== null,
            ]));

        // IPS: MK bernilai mutu pada periode ini (lulus/gagal tidak masuk IP)
        $periodeIni = $semuaDetail->where('periode_id', $periode->id);
        $bermutu = $periodeIni->whereNotNull('mutu');
        $ips = $bermutu->sum(fn ($d) => $d->mk->sks_total) > 0
            ? $bermutu->sum(fn ($d) => $d->mutu * $d->mk->sks_total) / $bermutu->sum(fn ($d) => $d->mk->sks_total)
            : 0;

        // Kumulatif: nilai terbaik per MK unik
        $perMk = $semuaDetail->where('bernilai', true)->groupBy(fn ($d) => $d->mk->id);
        $sksLulus = 0;
        $totalMutuSks = 0.0;
        $totalSksBermutu = 0;
        foreach ($perMk as $riwayat) {
            $terbaik = $riwayat->sortByDesc(fn ($d) => $d->mutu ?? ($d->lulus ? 0.01 : -1))->first();
            if ($terbaik->lulus) {
                $sksLulus += $terbaik->mk->sks_total;
            }
            if ($terbaik->mutu !== null) {
                $totalMutuSks += $terbaik->mutu * $terbaik->mk->sks_total;
                $totalSksBermutu += $terbaik->mk->sks_total;
            }
        }
        $ipk = $totalSksBermutu > 0 ? $totalMutuSks / $totalSksBermutu : 0;

        return MahasiswaSemester::updateOrCreate(
            ['mahasiswa_id' => $mahasiswa->id, 'periode_id' => $periode->id],
            [
                'status' => 'aktif',
                'sks_semester' => $periodeIni->sum(fn ($d) => $d->mk->sks_total),
                'ips' => round($ips, 2),
                'sks_total' => $sksLulus,
                'ipk' => round($ipk, 2),
            ]
        );
    }

    /** Kunci seluruh nilai kelas (setelah ini perubahan lewat berita acara). */
    public function kunciNilai(KelasKuliah $kelas): int
    {
        return $kelas->peserta()
            ->where('status', 'aktif')
            ->where('nilai_terkunci', false)
            ->update(['nilai_terkunci' => true, 'nilai_dikunci_pada' => now()]);
    }
}

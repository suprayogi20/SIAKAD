<?php

namespace App\Services;

use App\Models\EdomJawaban;
use App\Models\EdomPengisian;
use App\Models\EdomPertanyaan;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Mahasiswa;
use App\Models\Periode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * EDOM — evaluasi dosen oleh mahasiswa. Anonim ke dosen: hasil agregat
 * (hasilKelas) tidak pernah membawa identitas mahasiswa, hanya rata-rata
 * skor per pertanyaan dan daftar komentar bebas nama.
 */
class EdomService
{
    public function pertanyaanAktif(): Collection
    {
        return EdomPertanyaan::where('is_aktif', true)->orderBy('urutan')->get();
    }

    /** Kelas (krs_detail aktif) pada suatu periode yang belum dievaluasi mahasiswa. */
    public function kelasBelumDievaluasi(Mahasiswa $mahasiswa, Periode $periode): Collection
    {
        // Belum ada bank pertanyaan aktif → tidak ada yang bisa diisi, jangan kunci mahasiswa selamanya
        if ($this->pertanyaanAktif()->isEmpty()) {
            return collect();
        }

        $krsIds = Krs::where('mahasiswa_id', $mahasiswa->id)->where('periode_id', $periode->id)->pluck('id');

        return KrsDetail::whereIn('krs_id', $krsIds)->where('status', 'aktif')
            ->whereDoesntHave('edomPengisian')
            // Kelas konversi MBKM tidak punya dosen pengampu — tidak ada yang bisa dievaluasi
            ->whereHas('kelasKuliah.dosen')
            ->with(['kelasKuliah.mataKuliah', 'kelasKuliah.dosen.dosen'])
            ->get();
    }

    public function sudahLengkap(Mahasiswa $mahasiswa, Periode $periode): bool
    {
        return $this->kelasBelumDievaluasi($mahasiswa, $periode)->isEmpty();
    }

    /** @param  array<int,int>  $skorPerPertanyaan  [pertanyaan_id => skor 1-5] */
    public function simpanJawaban(KrsDetail $detail, array $skorPerPertanyaan, ?string $komentar): void
    {
        if ($detail->edomPengisian()->exists()) {
            throw new EdomException('Kelas ini sudah dievaluasi sebelumnya.');
        }

        $pertanyaanAktifIds = $this->pertanyaanAktif()->pluck('id');
        if ($pertanyaanAktifIds->isEmpty() || $pertanyaanAktifIds->diff(array_keys($skorPerPertanyaan))->isNotEmpty()) {
            throw new EdomException('Semua pertanyaan wajib dijawab.');
        }

        DB::transaction(function () use ($detail, $skorPerPertanyaan, $komentar) {
            $pengisian = $detail->edomPengisian()->create(['komentar' => $komentar]);
            foreach ($skorPerPertanyaan as $pertanyaanId => $skor) {
                $pengisian->jawaban()->create(['edom_pertanyaan_id' => $pertanyaanId, 'skor' => $skor]);
            }
        });
    }

    /** Ringkasan anonim hasil evaluasi satu kelas — tanpa identitas mahasiswa. */
    public function hasilKelas(KelasKuliah $kelas): object
    {
        $detailIds = $kelas->peserta()->where('status', 'aktif')->pluck('id');
        $pengisianIds = EdomPengisian::whereIn('krs_detail_id', $detailIds)->pluck('id');

        $rataPerPertanyaan = $this->pertanyaanAktif()->map(function ($pertanyaan) use ($pengisianIds) {
            $rata = EdomJawaban::whereIn('edom_pengisian_id', $pengisianIds)
                ->where('edom_pertanyaan_id', $pertanyaan->id)->avg('skor');

            return (object) ['pertanyaan' => $pertanyaan, 'rata' => $rata !== null ? round((float) $rata, 2) : null];
        });

        $komentar = EdomPengisian::whereIn('id', $pengisianIds)->whereNotNull('komentar')->pluck('komentar');

        return (object) [
            'jumlahResponden' => $pengisianIds->count(),
            'totalPeserta' => $detailIds->count(),
            'rataPerPertanyaan' => $rataPerPertanyaan,
            'rataKeseluruhan' => $rataPerPertanyaan->filter(fn ($r) => $r->rata !== null)->avg('rata'),
            'komentar' => $komentar,
        ];
    }
}

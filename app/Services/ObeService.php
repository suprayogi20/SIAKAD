<?php

namespace App\Services;

use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\KrsDetail;
use App\Models\Kurikulum;
use App\Models\NilaiKomponen;
use App\Models\Periode;
use Illuminate\Support\Collection;

/**
 * Hitung ketercapaian CPMK/CPL. MK bermetode huruf: skor CPMK = rata-rata
 * skor komponen (skala 0-100) yang mengukurnya lewat komponen_nilai.cpmk_id.
 * MK bermetode lulus_gagal tidak punya komponen nilai numerik, jadi skor
 * CPMK-nya dipakai dari proporsi peserta yang lulus (lulus=100, tidak
 * lulus=0), karena CPMK di MK jenis ini dibebankan ke seluruh mata kuliah,
 * bukan ke komponen tertentu. Skor CPL = rata-rata tertimbang skor CPMK yang
 * menyumbang ke CPL itu (bobot dari matriks cpmk_cpl).
 */
class ObeService
{
    public function ketercapaianCpmk(Cpmk $cpmk, ?Periode $periode = null): ?float
    {
        if ($cpmk->mataKuliah->metode_penilaian === 'lulus_gagal') {
            return $this->ketercapaianCpmkLulusGagal($cpmk, $periode);
        }

        $rata = NilaiKomponen::whereHas('komponen', fn ($q) => $q->where('cpmk_id', $cpmk->id)
            ->when($periode, fn ($w) => $w->whereHas('kelasKuliah', fn ($k) => $k->where('periode_id', $periode->id))))
            ->avg('nilai');

        return $rata !== null ? round((float) $rata, 1) : null;
    }

    /** Skor CPMK dari MK lulus_gagal: persentase peserta yang lulus mata kuliahnya. */
    private function ketercapaianCpmkLulusGagal(Cpmk $cpmk, ?Periode $periode): ?float
    {
        $query = KrsDetail::where('status', 'aktif')->whereNotNull('nilai_status')
            ->whereHas('kelasKuliah', fn ($q) => $q->where('mata_kuliah_id', $cpmk->mata_kuliah_id)
                ->when($periode, fn ($w) => $w->where('periode_id', $periode->id)));

        $total = (clone $query)->count();
        if ($total === 0) {
            return null;
        }

        $lulus = (clone $query)->where('nilai_status', 'lulus')->count();

        return round($lulus / $total * 100, 1);
    }

    public function ketercapaianCpl(Cpl $cpl, ?Periode $periode = null): ?float
    {
        $totalBobot = 0.0;
        $totalSkor = 0.0;

        foreach ($cpl->cpmk as $cpmk) {
            $skor = $this->ketercapaianCpmk($cpmk, $periode);
            if ($skor === null) {
                continue;
            }
            $bobot = (float) $cpmk->pivot->bobot;
            $totalSkor += $skor * $bobot;
            $totalBobot += $bobot;
        }

        return $totalBobot > 0 ? round($totalSkor / $totalBobot, 1) : null;
    }

    /** Ringkasan ketercapaian seluruh CPL suatu kurikulum, untuk dashboard. */
    public function dashboardKurikulum(Kurikulum $kurikulum, ?Periode $periode = null): Collection
    {
        return $kurikulum->cpl()->with('cpmk.mataKuliah')->orderBy('kode')->get()
            ->map(fn ($cpl) => (object) [
                'cpl' => $cpl,
                'skor' => $this->ketercapaianCpl($cpl, $periode),
                'jumlahCpmk' => $cpl->cpmk->count(),
            ]);
    }
}

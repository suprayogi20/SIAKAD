<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\TracerStudy;
use Illuminate\Support\Collection;

class TracerStudyService
{
    /**
     * Tahun survei yang relevan untuk alumni — dari tahun setelah yudisium
     * sampai tahun berjalan (tracer study lazimnya disurvei tahun ke-1 &
     * ke-2 setelah lulus, tapi tidak dibatasi kalau lebih lama).
     *
     * @return Collection<int, int>
     */
    public function tahunTersedia(Mahasiswa $mahasiswa): Collection
    {
        $tahunLulus = $mahasiswa->yudisium?->tanggal_yudisium?->year
            ?? $mahasiswa->yudisium?->created_at->year
            ?? now()->year;

        return collect(range($tahunLulus + 1, now()->year));
    }

    /** Tahun yang belum diisi sama sekali — dipakai untuk badge pengingat. */
    public function tahunBelumDiisi(Mahasiswa $mahasiswa): Collection
    {
        $sudahDiisi = $mahasiswa->tracerStudy()->pluck('tahun_survei');

        return $this->tahunTersedia($mahasiswa)->diff($sudahDiisi)->values();
    }

    public function simpan(Mahasiswa $mahasiswa, array $data): TracerStudy
    {
        return TracerStudy::updateOrCreate(
            ['mahasiswa_id' => $mahasiswa->id, 'tahun_survei' => $data['tahun_survei']],
            $data
        );
    }

    /** Ringkasan respons tracer study untuk BAAK/kaprodi — dilingkupi prodi. */
    public function ringkasan(?array $prodiIds): object
    {
        $lulusanQuery = fn () => Mahasiswa::where('status', 'lulus')
            ->when($prodiIds !== null, fn ($q) => $q->whereIn('program_studi_id', $prodiIds));

        $totalLulusan = $lulusanQuery()->count();
        $lulusanIds = $lulusanQuery()->pluck('id');
        $sudahMengisi = $lulusanQuery()->whereHas('tracerStudy')->count();

        // Entri TERBARU per mahasiswa (bukan seluruh riwayat tahun survei)
        $responden = TracerStudy::whereIn('mahasiswa_id', $lulusanIds)->get()
            ->groupBy('mahasiswa_id')
            ->map(fn ($grup) => $grup->sortByDesc('tahun_survei')->first());

        $bekerja = $responden->whereIn('status_kerja', ['bekerja_penuh_waktu', 'bekerja_paruh_waktu', 'wiraswasta'])->count();
        $rataTungguBulan = $responden->whereNotNull('waktu_tunggu_bulan')->avg('waktu_tunggu_bulan');
        $kurangEnamBulan = $responden->whereNotNull('waktu_tunggu_bulan')->where('waktu_tunggu_bulan', '<=', 6)->count();
        $totalWaktuTungguTerisi = $responden->whereNotNull('waktu_tunggu_bulan')->count();

        $kesesuaianDist = $responden->whereNotNull('kesesuaian_bidang')->countBy('kesesuaian_bidang');
        $kesesuaianTinggi = ($kesesuaianDist['sangat_sesuai'] ?? 0) + ($kesesuaianDist['sesuai'] ?? 0);
        $totalKesesuaianTerisi = $responden->whereNotNull('kesesuaian_bidang')->count();

        return (object) [
            'totalLulusan' => $totalLulusan,
            'sudahMengisi' => $sudahMengisi,
            'pctResponRate' => $totalLulusan ? round($sudahMengisi / $totalLulusan * 100) : null,
            'pctBekerja' => $responden->count() ? round($bekerja / $responden->count() * 100) : null,
            'rataTungguBulan' => $rataTungguBulan !== null ? round($rataTungguBulan, 1) : null,
            'pctTungguCepat' => $totalWaktuTungguTerisi ? round($kurangEnamBulan / $totalWaktuTungguTerisi * 100) : null,
            'pctKesesuaianTinggi' => $totalKesesuaianTerisi ? round($kesesuaianTinggi / $totalKesesuaianTerisi * 100) : null,
            'jumlahResponden' => $responden->count(),
        ];
    }

    /** Daftar lulusan + status pengisian, untuk halaman rekap BAAK/kaprodi. */
    public function daftarLulusan(?array $prodiIds): Collection
    {
        return Mahasiswa::where('status', 'lulus')
            ->when($prodiIds !== null, fn ($q) => $q->whereIn('program_studi_id', $prodiIds))
            ->with(['programStudi', 'yudisium', 'tracerStudy' => fn ($q) => $q->orderByDesc('tahun_survei')])
            ->orderByDesc('id')
            ->get();
    }
}

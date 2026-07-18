<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\KelasKuliah;
use App\Models\KrsDetail;
use App\Models\Periode;
use App\Services\KrsException;
use App\Services\KrsService;
use Illuminate\Http\Request;

class KrsController extends Controller
{
    public function __construct(private KrsService $krsService) {}

    private function mahasiswa(Request $request)
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403, 'Akun ini tidak tertaut ke data mahasiswa.');

        return $mahasiswa;
    }

    public function index(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);
        $periode = Periode::aktifSaatIni();

        if (! $periode) {
            return view('krs.index', [
                'periode' => null, 'krs' => null, 'detail' => collect(),
                'penawaran' => collect(), 'totalSks' => 0, 'masaKrs' => false,
            ]);
        }

        $krs = $this->krsService->bukaKrs($mahasiswa, $periode);

        $detail = $krs->detail()->where('status', 'aktif')
            ->with(['kelasKuliah.mataKuliah', 'kelasKuliah.jadwal.ruang', 'kelasKuliah.dosen.dosen'])
            ->get();

        $penawaran = KelasKuliah::where('periode_id', $periode->id)
            ->whereHas('mataKuliah', fn ($q) => $q->where('kurikulum_id', $mahasiswa->kurikulum_id)->where('is_aktif', true))
            ->with(['mataKuliah.prasyarat', 'jadwal.ruang', 'dosen.dosen'])
            ->get()
            ->sortBy([['mataKuliah.semester_paket', 'asc'], ['mataKuliah.kode', 'asc'], ['nama', 'asc']]);

        return view('krs.index', [
            'periode' => $periode,
            'krs' => $krs,
            'detail' => $detail,
            'penawaran' => $penawaran,
            'totalSks' => $detail->sum(fn ($d) => $d->kelasKuliah->mataKuliah->sks_total),
            'masaKrs' => $this->krsService->masaKrsBerlangsung($periode),
        ]);
    }

    public function ambil(Request $request)
    {
        $request->validate(['kelas_kuliah_id' => ['required', 'integer']]);
        $mahasiswa = $this->mahasiswa($request);
        $periode = Periode::aktifSaatIni();
        abort_unless($periode, 404);

        $krs = $this->krsService->bukaKrs($mahasiswa, $periode);

        try {
            $this->krsService->ambilKelas($krs, (int) $request->kelas_kuliah_id);
        } catch (KrsException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        return back()->with('sukses', 'Mata kuliah berhasil ditambahkan ke KRS.');
    }

    public function batal(Request $request, KrsDetail $detail)
    {
        $mahasiswa = $this->mahasiswa($request);
        abort_unless($detail->krs->mahasiswa_id === $mahasiswa->id, 403);

        try {
            $this->krsService->batalkanKelas($detail->krs, $detail);
        } catch (KrsException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        return back()->with('sukses', 'Mata kuliah dibatalkan dari KRS.');
    }

    public function ajukan(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);
        $periode = Periode::aktifSaatIni();
        abort_unless($periode, 404);

        $krs = $this->krsService->bukaKrs($mahasiswa, $periode);

        try {
            $this->krsService->ajukan($krs);
        } catch (KrsException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        return back()->with('sukses', $krs->fresh()->status === 'disetujui'
            ? 'KRS disetujui.'
            : 'KRS diajukan — menunggu persetujuan dosen PA.');
    }
}

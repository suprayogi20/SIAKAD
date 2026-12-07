<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\MbkmKegiatanRequest;
use App\Models\Dosen;
use App\Models\MbkmKegiatan;
use App\Models\Periode;
use App\Services\MbkmException;
use App\Services\MbkmService;
use Illuminate\Http\Request;

class MbkmController extends Controller
{
    public function __construct(private MbkmService $mbkm) {}

    private function mahasiswa(Request $request)
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403, 'Akun ini tidak tertaut ke data mahasiswa.');

        return $mahasiswa;
    }

    public function index(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);

        return view('mbkm-saya.index', [
            'kegiatan' => $mahasiswa->mbkmKegiatan()->with(['periode', 'dosenPembimbing', 'mataKuliahKonversi'])->latest()->get(),
            'periode' => Periode::aktifSaatIni(),
            'dosen' => Dosen::where('program_studi_id', $mahasiswa->program_studi_id)->where('is_aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function store(MbkmKegiatanRequest $request)
    {
        $mahasiswa = $this->mahasiswa($request);
        $periode = Periode::aktifSaatIni();
        abort_unless($periode, 404, 'Belum ada periode aktif.');

        $this->mbkm->ajukan($mahasiswa, $request->validated() + ['periode_id' => $periode->id]);

        return back()->with('sukses', 'Kegiatan MBKM berhasil diajukan — menunggu persetujuan dosen wali.');
    }

    public function batal(Request $request, MbkmKegiatan $kegiatan)
    {
        $mahasiswa = $this->mahasiswa($request);
        abort_unless($kegiatan->mahasiswa_id === $mahasiswa->id, 403);

        try {
            $this->mbkm->batalkan($kegiatan);
        } catch (MbkmException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        return back()->with('sukses', 'Kegiatan MBKM dibatalkan.');
    }
}

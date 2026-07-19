<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Models\Periode;
use App\Models\TugasAkhir;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TugasAkhirSayaController extends Controller
{
    private function mahasiswa(Request $request)
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403, 'Akun ini tidak tertaut ke data mahasiswa.');

        return $mahasiswa;
    }

    public function index(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);

        return view('tugas-akhir.index', [
            'ta' => TugasAkhir::where('mahasiswa_id', $mahasiswa->id)
                ->whereNot('status', 'dibatalkan')
                ->with(['pembimbing1', 'pembimbing2', 'penguji1', 'penguji2', 'ruangSidang', 'bimbingan.dosen'])
                ->latest()
                ->first(),
            'periode' => Periode::aktifSaatIni(),
            'minBimbingan' => (int) Pengaturan::nilai('min_bimbingan_sidang', 8),
        ]);
    }

    public function store(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);
        $periode = Periode::aktifSaatIni();
        abort_unless($periode, 404, 'Belum ada periode aktif.');

        $data = $request->validate([
            'jenis' => ['required', Rule::in(['skripsi', 'tesis', 'disertasi'])],
            'judul' => ['required', 'string', 'max:500'],
            'judul_en' => ['nullable', 'string', 'max:500'],
        ]);

        $adaAktif = TugasAkhir::where('mahasiswa_id', $mahasiswa->id)
            ->whereNot('status', 'dibatalkan')
            ->exists();
        if ($adaAktif) {
            return back()->with('gagal', 'Anda sudah memiliki pengajuan tugas akhir yang aktif.');
        }

        TugasAkhir::create($data + [
            'mahasiswa_id' => $mahasiswa->id,
            'periode_id' => $periode->id,
            'status' => 'diajukan',
        ]);

        return back()->with('sukses', 'Judul tugas akhir diajukan — menunggu persetujuan prodi.');
    }

    /** Mahasiswa mencatat sesi bimbingan; pembimbing memvalidasi. */
    public function catatBimbingan(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);

        $ta = TugasAkhir::where('mahasiswa_id', $mahasiswa->id)
            ->whereIn('status', ['bimbingan', 'revisi'])
            ->first();
        if (! $ta) {
            return back()->with('gagal', 'Tugas akhir belum berstatus bimbingan.');
        }

        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'topik' => ['required', 'string', 'max:2000'],
        ]);

        $ta->bimbingan()->create($data);

        return back()->with('sukses', 'Catatan bimbingan ditambahkan — menunggu validasi pembimbing.');
    }
}

<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\Krs;
use App\Models\Periode;
use Illuminate\Http\Request;

class PerwalianController extends Controller
{
    private function dosen(Request $request)
    {
        $dosen = $request->user()->dosen;
        abort_unless($dosen, 403, 'Akun ini tidak tertaut ke data dosen.');

        return $dosen;
    }

    public function index(Request $request)
    {
        $dosen = $this->dosen($request);
        $periode = Periode::aktifSaatIni();

        $anakWali = $dosen->mahasiswaWali()
            ->with(['programStudi', 'krs' => fn ($q) => $q->where('periode_id', $periode?->id)])
            ->orderBy('nim')
            ->paginate(25);

        return view('perwalian.index', [
            'anakWali' => $anakWali,
            'periode' => $periode,
        ]);
    }

    public function show(Request $request, Krs $krs)
    {
        $dosen = $this->dosen($request);
        abort_unless($krs->mahasiswa->dosen_pa_id === $dosen->id, 403);

        $krs->load([
            'mahasiswa.programStudi',
            'periode',
            'detail' => fn ($q) => $q->where('status', 'aktif'),
            'detail.kelasKuliah.mataKuliah',
            'detail.kelasKuliah.jadwal.ruang',
            'detail.kelasKuliah.dosen.dosen',
        ]);

        return view('perwalian.show', [
            'krs' => $krs,
            'totalSks' => $krs->detail->sum(fn ($d) => $d->kelasKuliah->mataKuliah->sks_total),
        ]);
    }

    public function setujui(Request $request, Krs $krs)
    {
        $dosen = $this->dosen($request);
        abort_unless($krs->mahasiswa->dosen_pa_id === $dosen->id, 403);

        if ($krs->status !== 'diajukan') {
            return back()->with('gagal', 'Hanya KRS berstatus diajukan yang bisa disetujui.');
        }

        $krs->update([
            'status' => 'disetujui',
            'disetujui_pada' => now(),
            'disetujui_oleh' => $dosen->id,
            'catatan_pa' => $request->input('catatan_pa'),
        ]);

        return back()->with('sukses', "KRS {$krs->mahasiswa->nim} disetujui.");
    }

    public function revisi(Request $request, Krs $krs)
    {
        $dosen = $this->dosen($request);
        abort_unless($krs->mahasiswa->dosen_pa_id === $dosen->id, 403);

        $request->validate(['catatan_pa' => ['required', 'string', 'max:1000']],
            [], ['catatan_pa' => 'catatan revisi']);

        if ($krs->status !== 'diajukan') {
            return back()->with('gagal', 'Hanya KRS berstatus diajukan yang bisa dikembalikan.');
        }

        $krs->update([
            'status' => 'revisi',
            'catatan_pa' => $request->input('catatan_pa'),
        ]);

        return back()->with('sukses', "KRS {$krs->mahasiswa->nim} dikembalikan untuk direvisi.");
    }
}

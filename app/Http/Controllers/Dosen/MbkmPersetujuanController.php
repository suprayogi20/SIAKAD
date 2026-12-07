<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\MbkmKegiatan;
use App\Services\MbkmException;
use App\Services\MbkmService;
use Illuminate\Http\Request;

class MbkmPersetujuanController extends Controller
{
    public function __construct(private MbkmService $mbkm) {}

    private function dosen(Request $request)
    {
        $dosen = $request->user()->dosen;
        abort_unless($dosen, 403, 'Akun ini tidak tertaut ke data dosen.');

        return $dosen;
    }

    /** Kegiatan MBKM mahasiswa perwalian yang menunggu persetujuan dosen PA. */
    public function index(Request $request)
    {
        $dosen = $this->dosen($request);

        return view('mbkm.persetujuan', [
            'kegiatan' => MbkmKegiatan::whereHas('mahasiswa', fn ($q) => $q->where('dosen_pa_id', $dosen->id))
                ->with(['mahasiswa', 'periode', 'dosenPembimbing'])
                ->latest()->get(),
        ]);
    }

    public function setujui(Request $request, MbkmKegiatan $kegiatan)
    {
        $dosen = $this->dosen($request);
        abort_unless($kegiatan->mahasiswa->dosen_pa_id === $dosen->id, 403);

        try {
            $this->mbkm->setujui($kegiatan, null, $request->input('catatan_pembimbing'));
        } catch (MbkmException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        return back()->with('sukses', "Kegiatan MBKM {$kegiatan->mahasiswa->nim} disetujui.");
    }

    public function tolak(Request $request, MbkmKegiatan $kegiatan)
    {
        $dosen = $this->dosen($request);
        abort_unless($kegiatan->mahasiswa->dosen_pa_id === $dosen->id, 403);

        $request->validate(['catatan_pembimbing' => ['required', 'string', 'max:1000']],
            [], ['catatan_pembimbing' => 'catatan penolakan']);

        try {
            $this->mbkm->tolak($kegiatan, $request->input('catatan_pembimbing'));
        } catch (MbkmException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        return back()->with('sukses', "Kegiatan MBKM {$kegiatan->mahasiswa->nim} ditolak.");
    }
}

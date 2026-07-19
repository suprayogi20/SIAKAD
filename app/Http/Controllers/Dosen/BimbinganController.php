<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\BimbinganLog;
use App\Models\TugasAkhir;
use Illuminate\Http\Request;

class BimbinganController extends Controller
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

        return view('bimbingan.index', [
            'daftarTa' => TugasAkhir::where(fn ($q) => $q
                ->where('pembimbing1_id', $dosen->id)
                ->orWhere('pembimbing2_id', $dosen->id))
                ->whereNot('status', 'dibatalkan')
                ->with(['mahasiswa.programStudi', 'bimbingan'])
                ->latest()
                ->paginate(20),
        ]);
    }

    public function validasi(Request $request, BimbinganLog $log)
    {
        $dosen = $this->dosen($request);
        $ta = $log->tugasAkhir;
        abort_unless(in_array($dosen->id, [$ta->pembimbing1_id, $ta->pembimbing2_id], true), 403);

        $log->update(['is_disetujui' => true, 'dosen_id' => $dosen->id]);

        return back()->with('sukses', 'Catatan bimbingan divalidasi.');
    }
}

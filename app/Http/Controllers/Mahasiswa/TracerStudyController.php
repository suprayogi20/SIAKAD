<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Http\Requests\TracerStudyRequest;
use App\Services\TracerStudyService;
use Illuminate\Http\Request;

class TracerStudyController extends Controller
{
    public function __construct(private TracerStudyService $tracer) {}

    public function index(Request $request)
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403, 'Akun ini tidak tertaut ke data mahasiswa.');
        abort_unless($mahasiswa->status === 'lulus', 403, 'Tracer study hanya untuk alumni yang sudah lulus.');

        return view('tracer-study-saya.index', [
            'riwayat' => $mahasiswa->tracerStudy()->orderByDesc('tahun_survei')->get(),
            'tahunBelumDiisi' => $this->tracer->tahunBelumDiisi($mahasiswa),
        ]);
    }

    public function store(TracerStudyRequest $request)
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403, 'Akun ini tidak tertaut ke data mahasiswa.');
        abort_unless($mahasiswa->status === 'lulus', 403, 'Tracer study hanya untuk alumni yang sudah lulus.');

        $this->tracer->simpan($mahasiswa, $request->validated());

        return back()->with('sukses', 'Terima kasih — data tracer study tersimpan.');
    }
}

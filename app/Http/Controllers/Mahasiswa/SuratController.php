<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\DokumenPengajuan;
use App\Models\Periode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SuratController extends Controller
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

        return view('surat.index', [
            'dokumen' => DokumenPengajuan::where('mahasiswa_id', $mahasiswa->id)
                ->with('pemroses')
                ->latest()
                ->paginate(15),
            'jenisSurat' => DokumenPengajuan::JENIS,
        ]);
    }

    public function store(Request $request)
    {
        $mahasiswa = $this->mahasiswa($request);

        $data = $request->validate([
            'jenis' => ['required', Rule::in(array_keys(DokumenPengajuan::JENIS))],
            'keperluan' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        DokumenPengajuan::create($data + [
            'mahasiswa_id' => $mahasiswa->id,
            'periode_id' => Periode::aktifSaatIni()?->id,
            'status' => 'diajukan',
        ]);

        return back()->with('sukses', 'Permohonan surat diajukan — menunggu proses BAAK.');
    }

    public function cetak(Request $request, DokumenPengajuan $dokumen)
    {
        abort_unless($dokumen->mahasiswa_id === $this->mahasiswa($request)->id, 403);
        abort_unless($dokumen->status === 'disetujui', 403, 'Surat belum disetujui.');

        $dokumen->load(['mahasiswa.programStudi', 'periode']);

        return view('surat.cetak', ['dokumen' => $dokumen]);
    }
}

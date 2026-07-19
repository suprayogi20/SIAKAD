<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\DokumenPengajuan;
use Illuminate\Http\Request;

class DokumenController extends Controller
{
    public function index()
    {
        return view('akademik.dokumen.index', [
            'dokumen' => DokumenPengajuan::with(['mahasiswa.programStudi', 'pemroses'])
                ->when(request('status'), fn ($q, $s) => $q->where('status', $s))
                ->when(request('cari'), fn ($q, $cari) => $q->whereHas('mahasiswa', fn ($w) => $w
                    ->where('nama', 'ilike', "%{$cari}%")->orWhere('nim', 'like', "%{$cari}%")))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'jenisSurat' => DokumenPengajuan::JENIS,
        ]);
    }

    public function setujui(Request $request, DokumenPengajuan $dokumen)
    {
        $data = $request->validate([
            'nomor' => ['required', 'string', 'max:60', 'unique:dokumen_pengajuan,nomor'],
        ], [], ['nomor' => 'nomor surat']);

        if ($dokumen->status !== 'diajukan') {
            return back()->with('gagal', 'Hanya pengajuan berstatus diajukan yang bisa diproses.');
        }

        $dokumen->update([
            'nomor' => $data['nomor'],
            'status' => 'disetujui',
            'diproses_oleh' => $request->user()->id,
            'diproses_pada' => now(),
        ]);

        return back()->with('sukses', "Surat {$dokumen->mahasiswa->nim} disetujui.");
    }

    public function tolak(Request $request, DokumenPengajuan $dokumen)
    {
        $data = $request->validate([
            'catatan_admin' => ['required', 'string', 'max:500'],
        ], [], ['catatan_admin' => 'alasan penolakan']);

        if ($dokumen->status !== 'diajukan') {
            return back()->with('gagal', 'Hanya pengajuan berstatus diajukan yang bisa ditolak.');
        }

        $dokumen->update([
            'status' => 'ditolak',
            'catatan_admin' => $data['catatan_admin'],
            'diproses_oleh' => $request->user()->id,
            'diproses_pada' => now(),
        ]);

        return back()->with('sukses', 'Pengajuan ditolak.');
    }
}

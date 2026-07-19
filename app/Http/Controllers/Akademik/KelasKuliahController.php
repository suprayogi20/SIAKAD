<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Akademik\KelasKuliahRequest;
use App\Models\KelasKuliah;
use App\Models\MataKuliah;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Services\NilaiService;

class KelasKuliahController extends Controller
{
    public function index()
    {
        $periodeId = request('periode_id') ?? Periode::aktifSaatIni()?->id;

        return view('akademik.kelas.index', [
            'kelas' => KelasKuliah::with(['mataKuliah', 'programStudi', 'dosen.dosen', 'jadwal.ruang', 'jadwalUjian'])
                ->when($periodeId, fn ($q) => $q->where('periode_id', $periodeId))
                ->when(request('program_studi_id'), fn ($q, $id) => $q->where('program_studi_id', $id))
                ->when(request('cari'), fn ($q, $cari) => $q->whereHas('mataKuliah', fn ($w) => $w
                    ->where('nama', 'ilike', "%{$cari}%")
                    ->orWhere('kode', 'ilike', "%{$cari}%")))
                ->orderBy('id')
                ->paginate(25)
                ->withQueryString(),
            'periode' => Periode::orderByDesc('kode')->get(),
            'programStudi' => ProgramStudi::where('is_aktif', true)->orderBy('nama')->get(),
            'mataKuliah' => MataKuliah::where('is_aktif', true)->orderBy('kode')->get(),
        ]);
    }

    public function store(KelasKuliahRequest $request)
    {
        KelasKuliah::create($request->validated());

        return back()->with('sukses', 'Kelas berhasil dibuka.');
    }

    public function update(KelasKuliahRequest $request, KelasKuliah $kelas)
    {
        if ($kelas->is_terkunci) {
            return back()->with('gagal', 'Kelas sudah dikunci dan tidak bisa diubah.');
        }

        $data = $request->validated();

        if ($data['kuota'] < $kelas->jumlah_peserta) {
            return back()->with('gagal', "Kuota tidak boleh lebih kecil dari jumlah peserta saat ini ({$kelas->jumlah_peserta}).");
        }

        $kelas->update($data);

        return back()->with('sukses', 'Kelas berhasil diperbarui.');
    }

    /** Kunci nilai kelas — setelah ini perubahan nilai lewat berita acara. */
    public function kunciNilai(KelasKuliah $kelas, NilaiService $nilaiService)
    {
        $jumlah = $nilaiService->kunciNilai($kelas);

        return back()->with('sukses', "Nilai {$jumlah} peserta kelas {$kelas->mataKuliah->kode} {$kelas->nama} dikunci.");
    }

    public function destroy(KelasKuliah $kelas)
    {
        if ($kelas->peserta()->exists()) {
            return back()->with('gagal', 'Kelas tidak bisa dihapus karena sudah memiliki peserta KRS.');
        }

        $kelas->jadwal()->delete();
        $kelas->dosen()->delete();
        $kelas->delete();

        return back()->with('sukses', 'Kelas berhasil dihapus.');
    }
}

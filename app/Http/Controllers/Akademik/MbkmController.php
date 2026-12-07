<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\MataKuliah;
use App\Models\MbkmKegiatan;
use App\Services\MbkmException;
use App\Services\MbkmService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MbkmController extends Controller
{
    public function __construct(private MbkmService $mbkm) {}

    /** Kegiatan MBKM yang sudah disetujui dosen PA — BAAK finalisasi konversi SKS/nilai. */
    public function index()
    {
        return view('akademik.mbkm.index', [
            'menunggu' => MbkmKegiatan::where('status', 'disetujui')
                ->with(['mahasiswa.programStudi', 'periode', 'dosenPembimbing'])->latest()->get(),
            'selesai' => MbkmKegiatan::where('status', 'selesai')
                ->with(['mahasiswa.programStudi', 'periode', 'mataKuliahKonversi'])->latest()->limit(30)->get(),
            'mataKuliah' => MataKuliah::where('metode_penilaian', 'lulus_gagal')->where('is_aktif', true)
                ->with('kurikulum.programStudi')->orderBy('kode')->get(),
        ]);
    }

    public function konversi(Request $request, MbkmKegiatan $kegiatan)
    {
        $data = $request->validate([
            'mata_kuliah_id' => ['required', 'exists:mata_kuliah,id'],
            'nilai_status' => ['required', Rule::in(['lulus', 'tidak_lulus'])],
        ]);

        try {
            $this->mbkm->selesaikanDanKonversi($kegiatan, MataKuliah::findOrFail($data['mata_kuliah_id']), $data['nilai_status']);
        } catch (MbkmException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        return back()->with('sukses', "Kegiatan MBKM {$kegiatan->mahasiswa->nim} berhasil dikonversi ke transkrip.");
    }
}

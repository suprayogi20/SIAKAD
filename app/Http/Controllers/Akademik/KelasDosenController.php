<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Concerns\MembatasiCakupanProdi;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\KelasDosen;
use App\Models\KelasKuliah;
use App\Models\Periode;
use Illuminate\Http\Request;

class KelasDosenController extends Controller
{
    use MembatasiCakupanProdi;

    /** Plotting dosen pengampu ke kelas (mendukung team teaching). */
    public function store(Request $request, KelasKuliah $kelas)
    {
        $this->pastikanBolehProdi($kelas->program_studi_id);

        $data = $request->validate([
            'dosen_id' => ['required', 'exists:dosen,id'],
            'sks_diampu' => ['required', 'numeric', 'min:0.5', 'max:24'],
            'rencana_pertemuan' => ['nullable', 'integer', 'min:1', 'max:32'],
            'is_koordinator' => ['boolean'],
        ]);

        if ($kelas->is_terkunci) {
            return back()->with('gagal', 'Kelas sudah dikunci.');
        }

        if ($kelas->dosen()->where('dosen_id', $data['dosen_id'])->exists()) {
            return back()->with('gagal', 'Dosen tersebut sudah menjadi pengampu kelas ini.');
        }

        $totalSks = $kelas->dosen()->sum('sks_diampu') + $data['sks_diampu'];
        if ($totalSks > $kelas->mataKuliah->sks_total) {
            return back()->with('gagal', "Total SKS diampu ({$totalSks}) melebihi SKS mata kuliah ({$kelas->mataKuliah->sks_total}).");
        }

        $kelas->dosen()->create([
            'dosen_id' => $data['dosen_id'],
            'sks_diampu' => $data['sks_diampu'],
            'rencana_pertemuan' => $data['rencana_pertemuan'] ?? $kelas->jumlah_pertemuan_rencana,
            'is_koordinator' => $data['is_koordinator'] ?? false,
        ]);

        return back()->with('sukses', 'Dosen pengampu berhasil ditambahkan.');
    }

    public function destroy(KelasKuliah $kelas, KelasDosen $pengampu)
    {
        $this->pastikanBolehProdi($kelas->program_studi_id);

        if ($kelas->is_terkunci) {
            return back()->with('gagal', 'Kelas sudah dikunci.');
        }

        abort_unless($pengampu->kelas_kuliah_id === $kelas->id, 404);

        $pengampu->delete();

        return back()->with('sukses', 'Dosen pengampu dihapus dari kelas.');
    }

    /** Rekap beban mengajar (total SKS diampu) per dosen pada suatu periode. */
    public function rekap()
    {
        $periodeId = request('periode_id') ?? Periode::aktifSaatIni()?->id;

        return view('akademik.beban-dosen.index', [
            'beban' => $this->batasiProdi(Dosen::query())
                ->withSum(['kelasDiampu as total_sks' => fn ($q) => $q
                    ->whereHas('kelasKuliah', fn ($w) => $w->where('periode_id', $periodeId)),
                ], 'sks_diampu')
                ->withCount(['kelasDiampu as jumlah_kelas' => fn ($q) => $q
                    ->whereHas('kelasKuliah', fn ($w) => $w->where('periode_id', $periodeId)),
                ])
                ->where('is_aktif', true)
                ->orderBy('nama')
                ->paginate(30)
                ->withQueryString(),
            'periode' => Periode::orderByDesc('kode')->get(),
            'periodeId' => $periodeId,
        ]);
    }
}

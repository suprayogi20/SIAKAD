<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\KelasKuliah;
use App\Models\Pertemuan;
use App\Models\Presensi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PresensiController extends Controller
{
    private function pastikanPengampu(Request $request, KelasKuliah $kelas): void
    {
        $dosen = $request->user()->dosen;
        abort_unless($dosen, 403, 'Akun ini tidak tertaut ke data dosen.');
        abort_unless(
            $kelas->dosen()->where('dosen_id', $dosen->id)->exists(),
            403,
            'Anda bukan pengampu kelas ini.'
        );
    }

    /** Daftar pertemuan (BAP) satu kelas — realisasi ditandingkan ke rencana RPS mata kuliah. */
    public function index(Request $request, KelasKuliah $kelas)
    {
        $this->pastikanPengampu($request, $kelas);

        $kelas->load(['mataKuliah.rps', 'periode']);

        $pertemuan = $kelas->pertemuan()->withCount([
            'presensi as hadir' => fn ($q) => $q->where('status', 'hadir'),
            'presensi as total_presensi',
        ])->orderBy('pertemuan_ke')->get();

        $rpsPerMinggu = $kelas->mataKuliah->rps->keyBy('pertemuan_ke');
        $pertemuanBerikutnya = $pertemuan->count() + 1;

        return view('presensi.index', [
            'kelas' => $kelas,
            'pertemuan' => $pertemuan,
            'rpsPerMinggu' => $rpsPerMinggu,
            'rpsBerikutnya' => $rpsPerMinggu->get($pertemuanBerikutnya),
            'pertemuanBerikutnya' => $pertemuanBerikutnya,
            'jumlahPeserta' => $kelas->peserta()->where('status', 'aktif')->count(),
        ]);
    }

    public function store(Request $request, KelasKuliah $kelas)
    {
        $this->pastikanPengampu($request, $kelas);

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'materi' => ['required', 'string', 'max:2000'],
            'metode' => ['required', Rule::in(['offline', 'online'])],
        ]);

        $ke = ((int) $kelas->pertemuan()->max('pertemuan_ke')) + 1;
        if ($ke > $kelas->jumlah_pertemuan_rencana + 4) {
            return back()->with('gagal', 'Jumlah pertemuan melebihi rencana — periksa kembali.');
        }

        $pertemuan = $kelas->pertemuan()->create($data + [
            'pertemuan_ke' => $ke,
            'dosen_id' => $request->user()->dosen->id,
        ]);

        // realisasi pertemuan pengampu (untuk pelaporan ajar dosen)
        $kelas->dosen()->where('dosen_id', $request->user()->dosen->id)
            ->increment('realisasi_pertemuan');

        return redirect()->route('presensi.show', [$kelas, $pertemuan])
            ->with('sukses', "Pertemuan ke-{$ke} dibuat — silakan isi presensi.");
    }

    /** Grid presensi satu pertemuan. */
    public function show(Request $request, KelasKuliah $kelas, Pertemuan $pertemuan)
    {
        $this->pastikanPengampu($request, $kelas);
        abort_unless($pertemuan->kelas_kuliah_id === $kelas->id, 404);

        $kelas->load(['mataKuliah', 'periode']);

        return view('presensi.show', [
            'kelas' => $kelas,
            'pertemuan' => $pertemuan,
            'rps' => $kelas->mataKuliah->rps()->where('pertemuan_ke', $pertemuan->pertemuan_ke)->first(),
            'peserta' => $kelas->peserta()->where('status', 'aktif')
                ->with(['krs.mahasiswa', 'presensi' => fn ($q) => $q->where('pertemuan_id', $pertemuan->id)])
                ->get()
                ->sortBy(fn ($d) => $d->krs->mahasiswa->nim),
        ]);
    }

    public function simpan(Request $request, KelasKuliah $kelas, Pertemuan $pertemuan)
    {
        $this->pastikanPengampu($request, $kelas);
        abort_unless($pertemuan->kelas_kuliah_id === $kelas->id, 404);

        $data = $request->validate([
            'status' => ['required', 'array'],
            'status.*' => [Rule::in(['hadir', 'izin', 'sakit', 'alpa'])],
        ]);

        $detailIds = $kelas->peserta()->where('status', 'aktif')->pluck('id');

        foreach ($data['status'] as $detailId => $status) {
            if (! $detailIds->contains((int) $detailId)) {
                continue;
            }
            Presensi::updateOrCreate(
                ['pertemuan_id' => $pertemuan->id, 'krs_detail_id' => $detailId],
                ['status' => $status]
            );
        }

        return back()->with('sukses', 'Presensi tersimpan.');
    }

    public function destroy(Request $request, KelasKuliah $kelas, Pertemuan $pertemuan)
    {
        $this->pastikanPengampu($request, $kelas);
        abort_unless($pertemuan->kelas_kuliah_id === $kelas->id, 404);

        $pertemuan->delete();
        $kelas->dosen()->where('dosen_id', $pertemuan->dosen_id)
            ->where('realisasi_pertemuan', '>', 0)
            ->decrement('realisasi_pertemuan');

        return redirect()->route('presensi.index', $kelas)->with('sukses', 'Pertemuan dihapus.');
    }
}

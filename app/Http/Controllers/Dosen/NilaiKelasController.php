<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\KelasKuliah;
use App\Models\NilaiKomponen;
use App\Models\Periode;
use App\Notifications\NilaiTerbit;
use App\Services\NilaiException;
use App\Services\NilaiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;

class NilaiKelasController extends Controller
{
    public function __construct(private NilaiService $nilaiService) {}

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

    public function index(Request $request)
    {
        $dosen = $request->user()->dosen;
        abort_unless($dosen, 403, 'Akun ini tidak tertaut ke data dosen.');

        $periodeId = request('periode_id') ?? Periode::aktifSaatIni()?->id;

        return view('nilai.index', [
            'kelas' => KelasKuliah::whereHas('dosen', fn ($q) => $q->where('dosen_id', $dosen->id))
                ->when($periodeId, fn ($q) => $q->where('periode_id', $periodeId))
                ->with(['mataKuliah', 'programStudi', 'komponenNilai'])
                ->withCount(['peserta as jumlah_dinilai' => fn ($q) => $q->where('status', 'aktif')
                    ->where(fn ($w) => $w->whereNotNull('nilai_huruf')->orWhereNotNull('nilai_status'))])
                ->withCount(['peserta as jumlah_aktif' => fn ($q) => $q->where('status', 'aktif')])
                ->get(),
            'periode' => Periode::orderByDesc('kode')->get(),
            'periodeId' => $periodeId,
        ]);
    }

    public function show(Request $request, KelasKuliah $kelas)
    {
        $this->pastikanPengampu($request, $kelas);

        $kelas->load(['mataKuliah.cpmk', 'komponenNilai', 'periode']);

        $peserta = $kelas->peserta()->where('status', 'aktif')
            ->with(['krs.mahasiswa', 'nilaiKomponen'])
            ->get()
            ->sortBy(fn ($d) => $d->krs->mahasiswa->nim);

        return view('nilai.show', [
            'kelas' => $kelas,
            'peserta' => $peserta,
            'terkunci' => $peserta->isNotEmpty() && $peserta->every(fn ($d) => $d->nilai_terkunci),
        ]);
    }

    /** Simpan definisi komponen penilaian (nama + bobot, total 100). */
    public function simpanKomponen(Request $request, KelasKuliah $kelas)
    {
        $this->pastikanPengampu($request, $kelas);

        $data = $request->validate([
            'komponen' => ['required', 'array', 'min:1', 'max:10'],
            'komponen.*.nama' => ['required', 'string', 'max:50'],
            'komponen.*.bobot' => ['required', 'numeric', 'min:1', 'max:100'],
            'komponen.*.cpmk_id' => ['nullable', Rule::exists('cpmk', 'id')->where('mata_kuliah_id', $kelas->mata_kuliah_id)],
        ], [], ['komponen.*.nama' => 'nama komponen', 'komponen.*.bobot' => 'bobot', 'komponen.*.cpmk_id' => 'CPMK']);

        try {
            $this->nilaiService->simpanKomponen($kelas, $data['komponen']);
        } catch (NilaiException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        return back()->with('sukses', 'Komponen penilaian disimpan.');
    }

    /** Simpan skor mentah per mahasiswa per komponen (grid massal). */
    public function simpanNilai(Request $request, KelasKuliah $kelas)
    {
        $this->pastikanPengampu($request, $kelas);

        if ($kelas->mataKuliah->metode_penilaian === 'lulus_gagal') {
            $status = $request->validate(['status' => ['array']])['status'] ?? [];
            $this->nilaiService->simpanStatusLulus($kelas, $status);

            return back()->with('sukses', 'Status kelulusan disimpan.');
        }

        $data = $request->validate([
            'nilai' => ['array'],
            'nilai.*.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [], ['nilai.*.*' => 'nilai']);

        $komponenIds = $kelas->komponenNilai()->pluck('id');
        $detailIds = $kelas->peserta()->where('status', 'aktif')->where('nilai_terkunci', false)->pluck('id');

        foreach ($data['nilai'] ?? [] as $detailId => $skorPerKomponen) {
            if (! $detailIds->contains((int) $detailId)) {
                continue;
            }
            foreach ($skorPerKomponen as $komponenId => $skor) {
                if (! $komponenIds->contains((int) $komponenId) || $skor === null || $skor === '') {
                    continue;
                }
                NilaiKomponen::updateOrCreate(
                    ['krs_detail_id' => $detailId, 'komponen_nilai_id' => $komponenId],
                    ['nilai' => $skor, 'diinput_oleh' => $request->user()->id]
                );
            }
        }

        return back()->with('sukses', 'Nilai tersimpan.');
    }

    /** Hitung nilai akhir seluruh peserta + perbarui IPS/IPK. */
    public function publikasi(Request $request, KelasKuliah $kelas)
    {
        $this->pastikanPengampu($request, $kelas);

        try {
            $jumlah = $this->nilaiService->publikasikanNilai($kelas);
        } catch (NilaiException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        $penerima = $kelas->peserta()->where('status', 'aktif')
            ->with('krs.mahasiswa.user')->get()
            ->pluck('krs.mahasiswa.user')->filter();
        Notification::send($penerima, new NilaiTerbit($kelas));

        return back()->with('sukses', "Nilai akhir {$jumlah} mahasiswa dihitung & dipublikasikan.");
    }
}

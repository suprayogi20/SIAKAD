<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\FakultasRequest;
use App\Models\Dosen;
use App\Models\Fakultas;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\User;

class FakultasController extends Controller
{
    private const PALET_WARNA = ['#1A4F8A', '#1A4F8A', '#3B72AD', '#5B8FC7', '#8AAFD8', '#B8CDE6'];

    public function index()
    {
        $totalFakultas = Fakultas::count();
        $totalProdiSemua = ProgramStudi::count();
        $totalDosenSemua = Dosen::where('is_aktif', true)->where('status_kepegawaian', 'tetap')->count();
        $totalMhsSemua = Mahasiswa::where('status', 'aktif')->count();

        $statusFilter = request('status');
        $fakultasList = Fakultas::withCount('programStudi')
            ->withCount(['dosen as dosen_tetap_count' => fn ($q) => $q->where('dosen.is_aktif', true)->where('dosen.status_kepegawaian', 'tetap')])
            ->withCount(['mahasiswa as mahasiswa_aktif_count' => fn ($q) => $q->where('mahasiswa.status', 'aktif')])
            ->when(request('cari'), fn ($q, $v) => $q->where(fn ($w) => $w
                ->whereLike('nama', "%{$v}%")
                ->orWhereLike('kode', "%{$v}%")))
            ->when($statusFilter === 'aktif', fn ($q) => $q->where('is_aktif', true))
            ->when($statusFilter === 'nonaktif', fn ($q) => $q->where('is_aktif', false))
            ->orderBy('kode')
            ->paginate(20)
            ->withQueryString();

        $fakultasIds = $fakultasList->pluck('id');
        $dekanPerFakultas = User::role('dekan')->whereIn('fakultas_id', $fakultasIds)->get()->keyBy('fakultas_id');
        $prodiPerFakultas = ProgramStudi::whereIn('fakultas_id', $fakultasIds)
            ->withCount('mahasiswa')
            ->orderBy('kode_pddikti')
            ->get()
            ->groupBy('fakultas_id');

        // Komposisi mahasiswa dihitung dari SELURUH fakultas (tidak terpengaruh filter tabel)
        $palet = self::PALET_WARNA;
        $komposisi = Fakultas::withCount(['mahasiswa as mhs_count' => fn ($q) => $q->where('mahasiswa.status', 'aktif')])
            ->orderByDesc('mhs_count')
            ->get()
            ->values()
            ->map(function ($f, $i) use ($totalMhsSemua, $palet) {
                $f->share_persen = $totalMhsSemua ? round($f->mhs_count / $totalMhsSemua * 100) : 0;
                $f->warna = $palet[$i] ?? end($palet);

                return $f;
            });

        return view('master.fakultas.index', [
            'fakultasList' => $fakultasList,
            'totalFakultas' => $totalFakultas,
            'totalProdiSemua' => $totalProdiSemua,
            'totalDosenSemua' => $totalDosenSemua,
            'totalMhsSemua' => $totalMhsSemua,
            'dekanPerFakultas' => $dekanPerFakultas,
            'prodiPerFakultas' => $prodiPerFakultas,
            'komposisi' => $komposisi,
        ]);
    }

    public function store(FakultasRequest $request)
    {
        Fakultas::create($request->validated());

        return back()->with('sukses', 'Fakultas berhasil ditambahkan.');
    }

    public function update(FakultasRequest $request, Fakultas $fakultas)
    {
        $fakultas->update($request->validated());

        return back()->with('sukses', 'Fakultas berhasil diperbarui.');
    }

    public function destroy(Fakultas $fakultas)
    {
        if ($fakultas->programStudi()->exists()) {
            return back()->with('gagal', 'Fakultas tidak bisa dihapus karena masih memiliki program studi.');
        }

        $fakultas->delete();

        return back()->with('sukses', 'Fakultas berhasil dihapus.');
    }
}

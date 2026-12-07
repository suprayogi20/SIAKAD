<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\ProgramStudiRequest;
use App\Models\Fakultas;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\ProgramStudi;
use App\Models\User;

class ProgramStudiController extends Controller
{
    public function index()
    {
        $semua = ProgramStudi::query();
        $totalProdi = (clone $semua)->count();
        $totalUnggul = (clone $semua)->where('akreditasi', 'Unggul')->count();
        $totalBelumAkreditasi = (clone $semua)->whereNull('akreditasi')->count();
        $totalMahasiswaSemua = Mahasiswa::whereIn('program_studi_id', (clone $semua)->pluck('id'))->count();

        $akreditasiChip = request('akreditasi');
        $programStudi = ProgramStudi::with('fakultas')
            ->withCount('mahasiswa')
            ->withCount(['dosen as dosen_tetap_count' => fn ($q) => $q->where('is_aktif', true)->where('status_kepegawaian', 'tetap')])
            ->withCount(['mahasiswa as mahasiswa_aktif_count' => fn ($q) => $q->where('status', 'aktif')])
            ->when(request('cari'), fn ($q, $v) => $q->where(fn ($w) => $w
                ->whereLike('nama', "%{$v}%")
                ->orWhereLike('kode_pddikti', "%{$v}%")
                ->orWhereHas('fakultas', fn ($f) => $f->whereLike('nama', "%{$v}%"))))
            ->when(request('fakultas_id'), fn ($q, $v) => $q->where('fakultas_id', $v))
            ->when(request('jenjang'), fn ($q, $v) => $q->where('jenjang', $v))
            ->when($akreditasiChip === 'kosong', fn ($q) => $q->whereNull('akreditasi'))
            ->when($akreditasiChip && $akreditasiChip !== 'kosong', fn ($q) => $q->where('akreditasi', $akreditasiChip))
            ->orderBy('kode_pddikti')
            ->paginate(20)
            ->withQueryString();

        $prodiIds = $programStudi->pluck('id');
        $kaprodiPerProdi = User::role('kaprodi')->whereIn('program_studi_id', $prodiIds)->get()->keyBy('program_studi_id');
        $kurikulumAktifPerProdi = Kurikulum::whereIn('program_studi_id', $prodiIds)->where('is_aktif', true)
            ->orderByDesc('tahun_mulai')->get()->unique('program_studi_id')->keyBy('program_studi_id');
        $angkatanPerProdi = Mahasiswa::whereIn('program_studi_id', $prodiIds)
            ->selectRaw('program_studi_id, angkatan, count(*) as jumlah')
            ->groupBy('program_studi_id', 'angkatan')
            ->orderByDesc('angkatan')
            ->get()
            ->groupBy('program_studi_id');

        // Distribusi peringkat akreditasi untuk chip filter — dari nilai NYATA di data, bukan daftar baku ditebak
        $akreditasiCounts = ProgramStudi::selectRaw("coalesce(akreditasi, 'kosong') as label, count(*) as jumlah")
            ->groupBy('label')->pluck('jumlah', 'label');

        return view('master.program-studi.index', [
            'programStudi' => $programStudi,
            'fakultas' => Fakultas::where('is_aktif', true)->orderBy('nama')->get(),
            'totalProdi' => $totalProdi,
            'totalUnggul' => $totalUnggul,
            'totalBelumAkreditasi' => $totalBelumAkreditasi,
            'totalMahasiswaSemua' => $totalMahasiswaSemua,
            'kaprodiPerProdi' => $kaprodiPerProdi,
            'kurikulumAktifPerProdi' => $kurikulumAktifPerProdi,
            'angkatanPerProdi' => $angkatanPerProdi,
            'akreditasiCounts' => $akreditasiCounts,
            'akreditasiChip' => $akreditasiChip,
        ]);
    }

    public function store(ProgramStudiRequest $request)
    {
        ProgramStudi::create($request->validated());

        return back()->with('sukses', 'Program studi berhasil ditambahkan.');
    }

    public function update(ProgramStudiRequest $request, ProgramStudi $programStudi)
    {
        $programStudi->update($request->validated());

        return back()->with('sukses', 'Program studi berhasil diperbarui.');
    }

    public function destroy(ProgramStudi $programStudi)
    {
        if ($programStudi->mahasiswa()->exists() || $programStudi->kurikulum()->exists()) {
            return back()->with('gagal', 'Program studi tidak bisa dihapus karena masih memiliki mahasiswa atau kurikulum.');
        }

        $programStudi->delete();

        return back()->with('sukses', 'Program studi berhasil dihapus.');
    }
}

<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Akademik\KurikulumRequest;
use App\Models\Kurikulum;
use App\Models\ProgramStudi;

class KurikulumController extends Controller
{
    public function index()
    {
        return view('akademik.kurikulum.index', [
            'kurikulum' => Kurikulum::with('programStudi')
                ->withCount('mataKuliah')
                ->when(request('program_studi_id'), fn ($q, $id) => $q->where('program_studi_id', $id))
                ->orderByDesc('tahun_mulai')
                ->paginate(20)
                ->withQueryString(),
            'programStudi' => ProgramStudi::where('is_aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function store(KurikulumRequest $request)
    {
        Kurikulum::create($request->validated());

        return back()->with('sukses', 'Kurikulum berhasil ditambahkan.');
    }

    public function update(KurikulumRequest $request, Kurikulum $kurikulum)
    {
        $kurikulum->update($request->validated());

        return back()->with('sukses', 'Kurikulum berhasil diperbarui.');
    }

    public function destroy(Kurikulum $kurikulum)
    {
        if ($kurikulum->mataKuliah()->exists() || $kurikulum->mahasiswa()->exists()) {
            return back()->with('gagal', 'Kurikulum tidak bisa dihapus karena masih memiliki mata kuliah atau mahasiswa.');
        }

        $kurikulum->delete();

        return back()->with('sukses', 'Kurikulum berhasil dihapus.');
    }
}

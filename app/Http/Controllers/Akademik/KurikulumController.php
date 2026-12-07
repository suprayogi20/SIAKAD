<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Concerns\MembatasiCakupanProdi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Akademik\KurikulumRequest;
use App\Models\Kurikulum;

class KurikulumController extends Controller
{
    use MembatasiCakupanProdi;

    public function index()
    {
        return view('akademik.kurikulum.index', [
            'kurikulum' => $this->batasiProdi(Kurikulum::query())
                ->with('programStudi')
                ->withCount(['mataKuliah', 'cpl'])
                ->when(request('program_studi_id'), fn ($q, $id) => $q->where('program_studi_id', $id))
                ->orderByDesc('tahun_mulai')
                ->paginate(20)
                ->withQueryString(),
            'programStudi' => $this->prodiCakupan(),
        ]);
    }

    public function store(KurikulumRequest $request)
    {
        $this->pastikanBolehProdi((int) $request->input('program_studi_id'));
        Kurikulum::create($request->validated());

        return back()->with('sukses', 'Kurikulum berhasil ditambahkan.');
    }

    public function update(KurikulumRequest $request, Kurikulum $kurikulum)
    {
        $this->pastikanBolehProdi($kurikulum->program_studi_id);
        $this->pastikanBolehProdi((int) $request->input('program_studi_id'));
        $kurikulum->update($request->validated());

        return back()->with('sukses', 'Kurikulum berhasil diperbarui.');
    }

    public function destroy(Kurikulum $kurikulum)
    {
        $this->pastikanBolehProdi($kurikulum->program_studi_id);

        if ($kurikulum->mataKuliah()->exists() || $kurikulum->mahasiswa()->exists()) {
            return back()->with('gagal', 'Kurikulum tidak bisa dihapus karena masih memiliki mata kuliah atau mahasiswa.');
        }

        $kurikulum->delete();

        return back()->with('sukses', 'Kurikulum berhasil dihapus.');
    }
}

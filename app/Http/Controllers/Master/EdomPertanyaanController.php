<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\EdomPertanyaanRequest;
use App\Models\EdomPertanyaan;

class EdomPertanyaanController extends Controller
{
    public function index()
    {
        return view('master.edom-pertanyaan.index', [
            'pertanyaan' => EdomPertanyaan::withCount('jawaban')->orderBy('urutan')->get(),
        ]);
    }

    public function store(EdomPertanyaanRequest $request)
    {
        $data = $request->validated();
        $data['urutan'] = $data['urutan'] ?? ((int) EdomPertanyaan::max('urutan') + 1);
        EdomPertanyaan::create($data);

        return back()->with('sukses', 'Pertanyaan EDOM berhasil ditambahkan.');
    }

    public function update(EdomPertanyaanRequest $request, EdomPertanyaan $edomPertanyaan)
    {
        $edomPertanyaan->update($request->validated());

        return back()->with('sukses', 'Pertanyaan EDOM berhasil diperbarui.');
    }

    public function destroy(EdomPertanyaan $edomPertanyaan)
    {
        if ($edomPertanyaan->jawaban()->exists()) {
            return back()->with('gagal', 'Pertanyaan tidak bisa dihapus karena sudah ada jawaban mahasiswa — nonaktifkan saja.');
        }

        $edomPertanyaan->delete();

        return back()->with('sukses', 'Pertanyaan EDOM berhasil dihapus.');
    }
}

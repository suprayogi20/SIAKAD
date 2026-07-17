<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\FakultasRequest;
use App\Models\Fakultas;

class FakultasController extends Controller
{
    public function index()
    {
        return view('master.fakultas.index', [
            'fakultas' => Fakultas::withCount('programStudi')
                ->orderBy('kode')
                ->paginate(20),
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

<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\RuangRequest;
use App\Models\Gedung;
use App\Models\Ruang;

class RuangController extends Controller
{
    public function index()
    {
        return view('master.ruang.index', [
            'ruang' => Ruang::with('gedung')->orderBy('kode')->paginate(20),
            'gedung' => Gedung::orderBy('nama')->get(),
        ]);
    }

    public function store(RuangRequest $request)
    {
        Ruang::create($request->validated());

        return back()->with('sukses', 'Ruang berhasil ditambahkan.');
    }

    public function update(RuangRequest $request, Ruang $ruang)
    {
        $ruang->update($request->validated());

        return back()->with('sukses', 'Ruang berhasil diperbarui.');
    }

    public function destroy(Ruang $ruang)
    {
        $ruang->delete();

        return back()->with('sukses', 'Ruang berhasil dihapus.');
    }
}

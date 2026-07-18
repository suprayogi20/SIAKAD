<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\GedungRequest;
use App\Models\Gedung;

class GedungController extends Controller
{
    public function index()
    {
        // Gedung dikelola dari halaman Gedung & Ruang
        return redirect()->route('master.ruang.index');
    }

    public function store(GedungRequest $request)
    {
        Gedung::create($request->validated());

        return back()->with('sukses', 'Gedung berhasil ditambahkan.');
    }

    public function update(GedungRequest $request, Gedung $gedung)
    {
        $gedung->update($request->validated());

        return back()->with('sukses', 'Gedung berhasil diperbarui.');
    }

    public function destroy(Gedung $gedung)
    {
        if ($gedung->ruang()->exists()) {
            return back()->with('gagal', 'Gedung tidak bisa dihapus karena masih memiliki ruang.');
        }

        $gedung->delete();

        return back()->with('sukses', 'Gedung berhasil dihapus.');
    }
}

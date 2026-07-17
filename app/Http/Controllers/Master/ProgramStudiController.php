<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\ProgramStudiRequest;
use App\Models\Fakultas;
use App\Models\ProgramStudi;

class ProgramStudiController extends Controller
{
    public function index()
    {
        return view('master.program-studi.index', [
            'programStudi' => ProgramStudi::with('fakultas')
                ->withCount('mahasiswa')
                ->orderBy('kode_pddikti')
                ->paginate(20),
            'fakultas' => Fakultas::where('is_aktif', true)->orderBy('nama')->get(),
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

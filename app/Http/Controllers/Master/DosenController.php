<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\DosenRequest;
use App\Models\Dosen;
use App\Models\ProgramStudi;

class DosenController extends Controller
{
    public function index()
    {
        return view('master.dosen.index', [
            'dosen' => Dosen::with('programStudi')
                ->when(request('cari'), fn ($q, $cari) => $q->where(fn ($w) => $w
                    ->where('nama', 'ilike', "%{$cari}%")
                    ->orWhere('nidn', 'like', "%{$cari}%")))
                ->orderBy('nama')
                ->paginate(20)
                ->withQueryString(),
            'programStudi' => ProgramStudi::where('is_aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function store(DosenRequest $request)
    {
        Dosen::create($request->validated());

        return back()->with('sukses', 'Dosen berhasil ditambahkan.');
    }

    public function update(DosenRequest $request, Dosen $dosen)
    {
        $dosen->update($request->validated());

        return back()->with('sukses', 'Data dosen berhasil diperbarui.');
    }

    public function destroy(Dosen $dosen)
    {
        if ($dosen->kelasDiampu()->exists() || $dosen->mahasiswaWali()->exists()) {
            return back()->with('gagal', 'Dosen tidak bisa dihapus karena masih mengampu kelas atau menjadi dosen PA. Nonaktifkan saja.');
        }

        $dosen->delete();

        return back()->with('sukses', 'Dosen berhasil dihapus.');
    }
}

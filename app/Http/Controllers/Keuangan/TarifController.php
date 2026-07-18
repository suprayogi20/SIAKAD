<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\JenisBiaya;
use App\Models\ProgramStudi;
use App\Models\Tarif;
use Illuminate\Http\Request;

class TarifController extends Controller
{
    public function index()
    {
        return view('keuangan.tarif.index', [
            'tarif' => Tarif::with(['jenisBiaya', 'programStudi'])
                ->orderBy('jenis_biaya_id')
                ->paginate(30)
                ->withQueryString(),
            'jenisBiaya' => JenisBiaya::withCount('tarif')->orderBy('kode')->get(),
            'programStudi' => ProgramStudi::where('is_aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function storeJenis(Request $request)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:jenis_biaya,kode'],
            'nama' => ['required', 'string', 'max:255'],
        ]);

        JenisBiaya::create($data + ['is_aktif' => true]);

        return back()->with('sukses', 'Jenis biaya ditambahkan.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis_biaya_id' => ['required', 'exists:jenis_biaya,id'],
            'program_studi_id' => ['nullable', 'exists:program_studi,id'],
            'angkatan' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'nominal' => ['required', 'integer', 'min:1'],
        ], [], ['jenis_biaya_id' => 'jenis biaya']);

        $duplikat = Tarif::where('jenis_biaya_id', $data['jenis_biaya_id'])
            ->where('program_studi_id', $data['program_studi_id'] ?? null)
            ->where('angkatan', $data['angkatan'] ?? null)
            ->exists();
        if ($duplikat) {
            return back()->with('gagal', 'Tarif untuk kombinasi jenis/prodi/angkatan tersebut sudah ada — ubah yang lama.');
        }

        Tarif::create($data);

        return back()->with('sukses', 'Tarif ditambahkan.');
    }

    public function update(Request $request, Tarif $tarif)
    {
        $data = $request->validate([
            'nominal' => ['required', 'integer', 'min:1'],
        ]);

        $tarif->update($data);

        return back()->with('sukses', 'Nominal tarif diperbarui.');
    }

    public function destroy(Tarif $tarif)
    {
        $tarif->delete();

        return back()->with('sukses', 'Tarif dihapus.');
    }
}

<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Akademik\MataKuliahRequest;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MataKuliahController extends Controller
{
    public function index()
    {
        return view('akademik.mata-kuliah.index', [
            'mataKuliah' => MataKuliah::with(['kurikulum.programStudi', 'prasyarat'])
                ->when(request('kurikulum_id'), fn ($q, $id) => $q->where('kurikulum_id', $id))
                ->when(request('cari'), fn ($q, $cari) => $q->where(fn ($w) => $w
                    ->where('nama', 'ilike', "%{$cari}%")
                    ->orWhere('kode', 'ilike', "%{$cari}%")))
                ->orderBy('semester_paket')
                ->orderBy('kode')
                ->paginate(30)
                ->withQueryString(),
            'kurikulum' => Kurikulum::with('programStudi')->where('is_aktif', true)->get(),
        ]);
    }

    public function store(MataKuliahRequest $request)
    {
        MataKuliah::create($request->validated());

        return back()->with('sukses', 'Mata kuliah berhasil ditambahkan.');
    }

    public function update(MataKuliahRequest $request, MataKuliah $mataKuliah)
    {
        $mataKuliah->update($request->validated());

        return back()->with('sukses', 'Mata kuliah berhasil diperbarui.');
    }

    public function destroy(MataKuliah $mataKuliah)
    {
        if ($mataKuliah->kelasKuliah()->exists()) {
            return back()->with('gagal', 'Mata kuliah tidak bisa dihapus karena sudah pernah dibuka kelasnya. Nonaktifkan saja.');
        }

        $mataKuliah->delete();

        return back()->with('sukses', 'Mata kuliah berhasil dihapus.');
    }

    public function tambahPrasyarat(Request $request, MataKuliah $mataKuliah)
    {
        $data = $request->validate([
            'prasyarat_id' => ['required', 'exists:mata_kuliah,id', Rule::notIn([$mataKuliah->id])],
            'jenis' => ['required', Rule::in(['lulus', 'pernah_ambil', 'bersamaan'])],
            'nilai_minimal' => ['nullable', 'string', 'max:3'],
        ]);

        $prasyarat = MataKuliah::findOrFail($data['prasyarat_id']);

        if ($prasyarat->kurikulum_id !== $mataKuliah->kurikulum_id) {
            return back()->with('gagal', 'Prasyarat harus berasal dari kurikulum yang sama.');
        }

        if ($mataKuliah->prasyarat()->where('prasyarat_id', $prasyarat->id)->exists()) {
            return back()->with('gagal', 'Mata kuliah tersebut sudah menjadi prasyarat.');
        }

        $mataKuliah->prasyarat()->attach($prasyarat->id, [
            'jenis' => $data['jenis'],
            'nilai_minimal' => $data['nilai_minimal'] ?? null,
        ]);

        return back()->with('sukses', 'Prasyarat berhasil ditambahkan.');
    }

    public function hapusPrasyarat(MataKuliah $mataKuliah, MataKuliah $prasyarat)
    {
        $mataKuliah->prasyarat()->detach($prasyarat->id);

        return back()->with('sukses', 'Prasyarat berhasil dihapus.');
    }
}

<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Concerns\MembatasiCakupanProdi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Akademik\MataKuliahRequest;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MataKuliahController extends Controller
{
    use MembatasiCakupanProdi;

    public function index()
    {
        $kurikulum = $this->batasiProdi(Kurikulum::query())
            ->with('programStudi')->where('is_aktif', true)
            ->orderBy('program_studi_id')->orderByDesc('tahun_mulai')
            ->get();

        // Tidak ada opsi "semua kurikulum" — selalu tampilkan satu kurikulum
        // spesifik, default ke yang pertama dalam cakupan pengguna.
        $kurikulumId = (int) (request('kurikulum_id') ?: $kurikulum->first()?->id);

        $mataKuliahPerSemester = $kurikulumId
            ? $this->batasiProdiRelasi(MataKuliah::query(), 'kurikulum')
                ->with(['kurikulum.programStudi', 'prasyarat'])
                ->where('kurikulum_id', $kurikulumId)
                ->when(request('cari'), fn ($q, $cari) => $q->where(fn ($w) => $w
                    ->where('nama', 'ilike', "%{$cari}%")
                    ->orWhere('kode', 'ilike', "%{$cari}%")))
                ->orderBy('semester_paket')
                ->orderBy('kode')
                ->get()
                ->groupBy('semester_paket')
            : collect();

        return view('akademik.mata-kuliah.index', [
            'mataKuliahPerSemester' => $mataKuliahPerSemester,
            'kurikulum' => $kurikulum,
            'kurikulumId' => $kurikulumId,
        ]);
    }

    private function pastikanBolehKurikulum(int $kurikulumId): void
    {
        $this->pastikanBolehProdi((int) Kurikulum::findOrFail($kurikulumId)->program_studi_id);
    }

    public function store(MataKuliahRequest $request)
    {
        $this->pastikanBolehKurikulum((int) $request->input('kurikulum_id'));
        MataKuliah::create($request->validated());

        return back()->with('sukses', 'Mata kuliah berhasil ditambahkan.');
    }

    public function update(MataKuliahRequest $request, MataKuliah $mataKuliah)
    {
        $this->pastikanBolehKurikulum($mataKuliah->kurikulum_id);
        $mataKuliah->update($request->validated());

        return back()->with('sukses', 'Mata kuliah berhasil diperbarui.');
    }

    public function destroy(MataKuliah $mataKuliah)
    {
        $this->pastikanBolehKurikulum($mataKuliah->kurikulum_id);

        if ($mataKuliah->kelasKuliah()->exists()) {
            return back()->with('gagal', 'Mata kuliah tidak bisa dihapus karena sudah pernah dibuka kelasnya. Nonaktifkan saja.');
        }

        $mataKuliah->delete();

        return back()->with('sukses', 'Mata kuliah berhasil dihapus.');
    }

    public function tambahPrasyarat(Request $request, MataKuliah $mataKuliah)
    {
        $this->pastikanBolehKurikulum($mataKuliah->kurikulum_id);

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
        $this->pastikanBolehKurikulum($mataKuliah->kurikulum_id);
        $mataKuliah->prasyarat()->detach($prasyarat->id);

        return back()->with('sukses', 'Prasyarat berhasil dihapus.');
    }
}

<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Concerns\MembatasiCakupanProdi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Akademik\CpmkRequest;
use App\Models\Cpl;
use App\Models\Cpmk;
use App\Models\MataKuliah;
use Illuminate\Http\Request;

class CpmkController extends Controller
{
    use MembatasiCakupanProdi;

    private function pastikanBolehMataKuliah(MataKuliah $mataKuliah): void
    {
        $this->pastikanBolehProdi((int) $mataKuliah->kurikulum->program_studi_id);
    }

    public function index(MataKuliah $mataKuliah)
    {
        $this->pastikanBolehMataKuliah($mataKuliah);

        $mataKuliah->load(['kurikulum.programStudi', 'cpmk.cpl', 'rps.cpmk']);

        return view('akademik.mata-kuliah.obe', [
            'mataKuliah' => $mataKuliah,
            'cpl' => $mataKuliah->kurikulum->cpl()->orderBy('kode')->get(),
        ]);
    }

    public function store(CpmkRequest $request, MataKuliah $mataKuliah)
    {
        $this->pastikanBolehMataKuliah($mataKuliah);
        $mataKuliah->cpmk()->create($request->validated());

        return back()->with('sukses', 'CPMK berhasil ditambahkan.');
    }

    public function update(CpmkRequest $request, MataKuliah $mataKuliah, Cpmk $cpmk)
    {
        $this->pastikanBolehMataKuliah($mataKuliah);
        abort_unless($cpmk->mata_kuliah_id === $mataKuliah->id, 404);

        $cpmk->update($request->validated());

        return back()->with('sukses', 'CPMK berhasil diperbarui.');
    }

    public function destroy(MataKuliah $mataKuliah, Cpmk $cpmk)
    {
        $this->pastikanBolehMataKuliah($mataKuliah);
        abort_unless($cpmk->mata_kuliah_id === $mataKuliah->id, 404);

        if ($cpmk->komponenNilai()->exists()) {
            return back()->with('gagal', 'CPMK tidak bisa dihapus karena sudah dipakai sebagai acuan komponen nilai.');
        }

        $cpmk->delete();

        return back()->with('sukses', 'CPMK berhasil dihapus.');
    }

    public function attachCpl(Request $request, MataKuliah $mataKuliah, Cpmk $cpmk)
    {
        $this->pastikanBolehMataKuliah($mataKuliah);
        abort_unless($cpmk->mata_kuliah_id === $mataKuliah->id, 404);

        $data = $request->validate([
            'cpl_id' => ['required', 'exists:cpl,id'],
            'bobot' => ['required', 'numeric', 'min:0.01', 'max:100'],
        ]);

        $cpl = $mataKuliah->kurikulum->cpl()->findOrFail($data['cpl_id']);

        if ($cpmk->cpl()->where('cpl_id', $cpl->id)->exists()) {
            return back()->with('gagal', 'CPL tersebut sudah dipetakan ke CPMK ini.');
        }

        $cpmk->cpl()->attach($cpl->id, ['bobot' => $data['bobot']]);

        return back()->with('sukses', 'Pemetaan ke CPL berhasil ditambahkan.');
    }

    public function detachCpl(MataKuliah $mataKuliah, Cpmk $cpmk, Cpl $cpl)
    {
        $this->pastikanBolehMataKuliah($mataKuliah);
        abort_unless($cpmk->mata_kuliah_id === $mataKuliah->id, 404);

        $cpmk->cpl()->detach($cpl->id);

        return back()->with('sukses', 'Pemetaan ke CPL dihapus.');
    }
}

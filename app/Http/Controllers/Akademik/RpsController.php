<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Concerns\MembatasiCakupanProdi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Akademik\RpsPertemuanRequest;
use App\Models\MataKuliah;
use App\Models\RpsPertemuan;
use Illuminate\Http\Request;

class RpsController extends Controller
{
    use MembatasiCakupanProdi;

    private function pastikanBolehMataKuliah(MataKuliah $mataKuliah): void
    {
        $this->pastikanBolehProdi((int) $mataKuliah->kurikulum->program_studi_id);
    }

    /** Dokumen RPS boleh dilihat kaprodi pemilik prodi, atau dosen yang pernah mengampu MK-nya. */
    public function cetak(Request $request, MataKuliah $mataKuliah)
    {
        $user = $request->user();
        $ids = $user->cakupanProdiIds();
        $bolehKaprodi = $user->can('kurikulum.kelola')
            && ($ids === null || in_array($mataKuliah->kurikulum->program_studi_id, $ids, true));
        $bolehDosen = $user->dosen && $mataKuliah->kelasKuliah()
            ->whereHas('dosen', fn ($q) => $q->where('dosen_id', $user->dosen->id))->exists();

        abort_unless($bolehKaprodi || $bolehDosen, 403);

        $mataKuliah->load(['kurikulum.programStudi', 'rps.cpmk']);

        return view('akademik.mata-kuliah.rps-cetak', ['mataKuliah' => $mataKuliah]);
    }

    public function store(RpsPertemuanRequest $request, MataKuliah $mataKuliah)
    {
        $this->pastikanBolehMataKuliah($mataKuliah);
        $mataKuliah->rps()->create($request->validated());

        return back()->with('sukses', 'Rencana pertemuan berhasil ditambahkan.');
    }

    public function update(RpsPertemuanRequest $request, MataKuliah $mataKuliah, RpsPertemuan $rps)
    {
        $this->pastikanBolehMataKuliah($mataKuliah);
        abort_unless($rps->mata_kuliah_id === $mataKuliah->id, 404);

        $rps->update($request->validated());

        return back()->with('sukses', 'Rencana pertemuan berhasil diperbarui.');
    }

    public function destroy(MataKuliah $mataKuliah, RpsPertemuan $rps)
    {
        $this->pastikanBolehMataKuliah($mataKuliah);
        abort_unless($rps->mata_kuliah_id === $mataKuliah->id, 404);

        $rps->delete();

        return back()->with('sukses', 'Rencana pertemuan berhasil dihapus.');
    }
}

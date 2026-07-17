<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\PeriodeRequest;
use App\Models\Periode;
use Illuminate\Support\Facades\DB;

class PeriodeController extends Controller
{
    public function index()
    {
        return view('master.periode.index', [
            'periode' => Periode::withCount('kelasKuliah')
                ->orderByDesc('kode')
                ->paginate(20),
        ]);
    }

    public function store(PeriodeRequest $request)
    {
        Periode::create($request->validated());

        return back()->with('sukses', 'Periode berhasil ditambahkan.');
    }

    public function update(PeriodeRequest $request, Periode $periode)
    {
        $periode->update($request->validated());

        return back()->with('sukses', 'Periode berhasil diperbarui.');
    }

    /** Jadikan periode ini satu-satunya periode aktif. */
    public function aktifkan(Periode $periode)
    {
        DB::transaction(function () use ($periode) {
            Periode::where('is_aktif', true)->update(['is_aktif' => false]);
            $periode->update(['is_aktif' => true]);
        });

        return back()->with('sukses', "Periode {$periode->kode} kini menjadi periode aktif.");
    }

    public function destroy(Periode $periode)
    {
        if ($periode->is_aktif || $periode->kelasKuliah()->exists()) {
            return back()->with('gagal', 'Periode aktif atau yang sudah memiliki kelas tidak bisa dihapus.');
        }

        $periode->kalenderAkademik()->delete();
        $periode->delete();

        return back()->with('sukses', 'Periode berhasil dihapus.');
    }
}

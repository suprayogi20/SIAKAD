<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\KalenderAkademikRequest;
use App\Models\KalenderAkademik;
use App\Models\Periode;

class KalenderAkademikController extends Controller
{
    public function index()
    {
        return view('master.kalender.index', [
            'kalender' => KalenderAkademik::with('periode')
                ->orderByDesc('mulai')
                ->paginate(30),
            'periode' => Periode::orderByDesc('kode')->get(),
        ]);
    }

    public function store(KalenderAkademikRequest $request)
    {
        KalenderAkademik::create($request->validated());

        return back()->with('sukses', 'Agenda kalender akademik berhasil ditambahkan.');
    }

    public function update(KalenderAkademikRequest $request, KalenderAkademik $kalenderAkademik)
    {
        $kalenderAkademik->update($request->validated());

        return back()->with('sukses', 'Agenda kalender akademik berhasil diperbarui.');
    }

    public function destroy(KalenderAkademik $kalenderAkademik)
    {
        $kalenderAkademik->delete();

        return back()->with('sukses', 'Agenda kalender akademik berhasil dihapus.');
    }
}

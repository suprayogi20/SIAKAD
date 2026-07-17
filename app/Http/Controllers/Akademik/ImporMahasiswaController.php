<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Services\ImporMahasiswaService;
use Illuminate\Http\Request;

class ImporMahasiswaController extends Controller
{
    public function index()
    {
        return view('akademik.mahasiswa.impor');
    }

    public function template()
    {
        return response()->download(base_path('docs/templates/template-mahasiswa.csv'));
    }

    public function store(Request $request, ImporMahasiswaService $impor)
    {
        $request->validate([
            'berkas' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ], [], ['berkas' => 'berkas CSV']);

        $hasil = $impor->proses($request->file('berkas')->getRealPath());

        return back()
            ->with('hasil_impor', $hasil)
            ->with(
                $hasil['gagal'] ? 'gagal' : 'sukses',
                "Impor selesai: {$hasil['berhasil']} berhasil, ".count($hasil['gagal']).' gagal.'
            );
    }
}

<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class TagihanSayaController extends Controller
{
    public function index(Request $request)
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403, 'Akun ini tidak tertaut ke data mahasiswa.');

        return view('tagihan-saya.index', [
            'tagihan' => $mahasiswa->tagihan()
                ->with(['periode', 'detail', 'pembayaran'])
                ->get()
                ->sortByDesc(fn ($t) => $t->periode->kode),
        ]);
    }
}

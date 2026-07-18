<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\KelasKuliah;
use App\Models\Periode;
use Illuminate\Http\Request;

class JadwalMengajarController extends Controller
{
    public function index(Request $request)
    {
        $dosen = $request->user()->dosen;
        abort_unless($dosen, 403, 'Akun ini tidak tertaut ke data dosen.');

        $periode = Periode::aktifSaatIni();

        $jadwal = collect();
        if ($periode) {
            $jadwal = KelasKuliah::where('periode_id', $periode->id)
                ->whereHas('dosen', fn ($q) => $q->where('dosen_id', $dosen->id))
                ->with(['mataKuliah', 'jadwal.ruang', 'programStudi'])
                ->get()
                ->flatMap(fn ($kelas) => $kelas->jadwal->map(fn ($j) => (object) [
                    'jadwal' => $j,
                    'kelas' => $kelas,
                ]))
                ->sortBy(fn ($r) => [$r->jadwal->hari, $r->jadwal->jam_mulai])
                ->groupBy(fn ($r) => $r->jadwal->hari);
        }

        return view('jadwal.mengajar', ['periode' => $periode, 'jadwalPerHari' => $jadwal]);
    }
}

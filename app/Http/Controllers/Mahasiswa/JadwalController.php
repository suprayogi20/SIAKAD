<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Periode;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    public function index(Request $request)
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403, 'Akun ini tidak tertaut ke data mahasiswa.');

        $periode = Periode::aktifSaatIni();

        $jadwal = collect();
        if ($periode) {
            $krs = $mahasiswa->krs()->where('periode_id', $periode->id)->first();
            if ($krs) {
                $jadwal = $krs->detail()->where('status', 'aktif')
                    ->with(['kelasKuliah.mataKuliah', 'kelasKuliah.jadwal.ruang', 'kelasKuliah.dosen.dosen'])
                    ->get()
                    ->flatMap(fn ($d) => $d->kelasKuliah->jadwal->map(fn ($j) => (object) [
                        'jadwal' => $j,
                        'kelas' => $d->kelasKuliah,
                    ]))
                    ->sortBy(fn ($r) => [$r->jadwal->hari, $r->jadwal->jam_mulai])
                    ->groupBy(fn ($r) => $r->jadwal->hari);
            }
        }

        return view('jadwal.index', ['periode' => $periode, 'jadwalPerHari' => $jadwal]);
    }
}

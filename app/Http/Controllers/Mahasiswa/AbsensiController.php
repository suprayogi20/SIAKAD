<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use App\Models\Periode;
use App\Models\Tagihan;
use Illuminate\Http\Request;

class AbsensiController extends Controller
{
    /** Rekap kehadiran + kartu ujian mahasiswa. */
    public function index(Request $request)
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403, 'Akun ini tidak tertaut ke data mahasiswa.');

        $periode = Periode::aktifSaatIni();
        $jenis = in_array(request('jenis'), ['uts', 'uas'], true) ? request('jenis') : 'uts';
        $ambang = (int) Pengaturan::nilai('syarat_kehadiran_ujian', 75);

        $rekap = collect();
        $menunggak = false;

        if ($periode) {
            $krs = $mahasiswa->krs()->where('periode_id', $periode->id)->first();
            $menunggak = Tagihan::adaTunggakan($mahasiswa->id, $periode->id);

            if ($krs) {
                $rekap = $krs->detail()->where('status', 'aktif')
                    ->with([
                        'kelasKuliah.mataKuliah',
                        'kelasKuliah.jadwalUjian.ruang',
                        'presensi.pertemuan',
                    ])
                    ->get()
                    ->map(function ($d) use ($ambang, $jenis) {
                        $persen = $d->persentaseKehadiran();

                        return (object) [
                            'detail' => $d,
                            'kelas' => $d->kelasKuliah,
                            'mk' => $d->kelasKuliah->mataKuliah,
                            'hadir' => $d->presensi->where('status', 'hadir')->count(),
                            'total' => $d->presensi->count(),
                            'persen' => $persen,
                            'memenuhi' => $persen >= $ambang,
                            'ujian' => $d->kelasKuliah->jadwalUjian->firstWhere('jenis', $jenis),
                        ];
                    });
            }
        }

        return view('absensi.index', [
            'mahasiswa' => $mahasiswa,
            'periode' => $periode,
            'rekap' => $rekap,
            'jenis' => $jenis,
            'ambang' => $ambang,
            'menunggak' => $menunggak,
            'layakCetak' => ! $menunggak && $rekap->isNotEmpty() && $rekap->every(fn ($r) => $r->memenuhi),
        ]);
    }
}

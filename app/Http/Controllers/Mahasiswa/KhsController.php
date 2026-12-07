<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Services\EdomService;
use Illuminate\Http\Request;

class KhsController extends Controller
{
    public function index(Request $request, EdomService $edom)
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403, 'Akun ini tidak tertaut ke data mahasiswa.');

        // EDOM wajib diisi untuk semua periode yang pernah diambil sebelum KHS bisa dilihat
        $periodeBelumEdom = $mahasiswa->krs()->with('periode')->get()->pluck('periode')->unique('id')
            ->filter(fn ($periode) => ! $edom->sudahLengkap($mahasiswa, $periode))
            ->sortByDesc('kode')->values();

        if ($periodeBelumEdom->isNotEmpty()) {
            return view('khs.wajib-edom', ['periodeBelumEdom' => $periodeBelumEdom]);
        }

        $semuaKrs = $mahasiswa->krs()
            ->with(['periode', 'detail' => fn ($q) => $q->where('status', 'aktif'),
                'detail.kelasKuliah.mataKuliah'])
            ->get()
            ->sortByDesc(fn ($krs) => $krs->periode->kode);

        $periodeDipilih = request('periode_id')
            ? $semuaKrs->firstWhere('periode_id', (int) request('periode_id'))
            : $semuaKrs->first();

        $akm = $periodeDipilih
            ? $mahasiswa->semester()->where('periode_id', $periodeDipilih->periode_id)->first()
            : null;

        // Transkrip: nilai terbaik per MK unik
        $transkrip = $semuaKrs
            ->flatMap(fn ($krs) => $krs->detail->map(fn ($d) => (object) [
                'periode' => $krs->periode->kode,
                'mk' => $d->kelasKuliah->mataKuliah,
                'detail' => $d,
            ]))
            ->filter(fn ($r) => $r->detail->nilai_huruf !== null || $r->detail->nilai_status !== null)
            ->groupBy(fn ($r) => $r->mk->id)
            ->map(fn ($riwayat) => $riwayat->sortByDesc(fn ($r) => $r->detail->nilai_mutu ?? ($r->detail->nilai_status === 'lulus' ? 0.01 : -1))->first())
            ->sortBy(fn ($r) => $r->mk->kode)
            ->values();

        return view('khs.index', [
            'mahasiswa' => $mahasiswa,
            'semuaKrs' => $semuaKrs,
            'krs' => $periodeDipilih,
            'akm' => $akm,
            'transkrip' => $transkrip,
            'sksLulus' => $transkrip->filter(fn ($r) => $r->detail->nilai_status === 'lulus')->sum(fn ($r) => $r->mk->sks_total),
            'akmTerakhir' => $mahasiswa->semester()->orderByDesc('periode_id')->first(),
        ]);
    }
}

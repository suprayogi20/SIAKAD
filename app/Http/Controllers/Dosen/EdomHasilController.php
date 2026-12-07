<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\KelasKuliah;
use App\Models\Periode;
use App\Services\EdomService;
use Illuminate\Http\Request;

class EdomHasilController extends Controller
{
    public function __construct(private EdomService $edom) {}

    /** Hasil EDOM anonim untuk kelas yang diampu dosen — tidak pernah membawa identitas mahasiswa. */
    public function index(Request $request)
    {
        $dosen = $request->user()->dosen;
        abort_unless($dosen, 403, 'Akun ini tidak tertaut ke data dosen.');

        $periodeId = request('periode_id') ?? Periode::aktifSaatIni()?->id;

        $kelas = KelasKuliah::whereHas('dosen', fn ($q) => $q->where('dosen_id', $dosen->id))
            ->when($periodeId, fn ($q) => $q->where('periode_id', $periodeId))
            ->with('mataKuliah')
            ->get()
            ->map(fn ($k) => (object) ['kelas' => $k, 'hasil' => $this->edom->hasilKelas($k)]);

        return view('edom-hasil.index', [
            'kelas' => $kelas,
            'periode' => Periode::orderByDesc('kode')->get(),
            'periodeId' => $periodeId,
        ]);
    }
}

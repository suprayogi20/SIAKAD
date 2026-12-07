<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Services\EdomException;
use App\Services\EdomService;
use Illuminate\Http\Request;

class EdomController extends Controller
{
    public function __construct(private EdomService $edom) {}

    /** Semua kelas (lintas periode) yang belum dievaluasi mahasiswa — dikelompokkan per periode. */
    public function index(Request $request)
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403, 'Akun ini tidak tertaut ke data mahasiswa.');

        $periodeDiambil = Krs::where('mahasiswa_id', $mahasiswa->id)
            ->whereHas('detail', fn ($q) => $q->where('status', 'aktif'))
            ->with('periode')->get()->pluck('periode')->unique('id')->sortByDesc('kode');

        $belumPerPeriode = $periodeDiambil->map(fn ($periode) => (object) [
            'periode' => $periode,
            'kelas' => $this->edom->kelasBelumDievaluasi($mahasiswa, $periode),
        ])->filter(fn ($p) => $p->kelas->isNotEmpty())->values();

        return view('edom.index', [
            'pertanyaan' => $this->edom->pertanyaanAktif(),
            'belumPerPeriode' => $belumPerPeriode,
        ]);
    }

    public function store(Request $request, KrsDetail $detail)
    {
        $mahasiswa = $request->user()->mahasiswa;
        abort_unless($mahasiswa, 403, 'Akun ini tidak tertaut ke data mahasiswa.');
        abort_unless($detail->krs->mahasiswa_id === $mahasiswa->id, 403);
        abort_unless($detail->status === 'aktif', 404);

        $pertanyaanIds = $this->edom->pertanyaanAktif()->pluck('id');
        $data = $request->validate([
            'skor' => ['required', 'array'],
            'skor.*' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['nullable', 'string', 'max:2000'],
        ]);

        $skor = collect($data['skor'])->only($pertanyaanIds->map(fn ($id) => (string) $id))
            ->mapWithKeys(fn ($v, $k) => [(int) $k => (int) $v])->all();

        try {
            $this->edom->simpanJawaban($detail, $skor, $data['komentar'] ?? null);
        } catch (EdomException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        return back()->with('sukses', 'Terima kasih — evaluasi tersimpan.');
    }
}

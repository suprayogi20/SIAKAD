<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\TugasAkhir;
use App\Models\Yudisium;
use App\Services\YudisiumException;
use App\Services\YudisiumService;
use Illuminate\Http\Request;

class YudisiumController extends Controller
{
    public function __construct(private YudisiumService $yudisiumService) {}

    public function index()
    {
        // Kandidat: TA selesai & belum masuk daftar yudisium
        $kandidat = Mahasiswa::where('status', 'aktif')
            ->whereIn('id', TugasAkhir::where('status', 'selesai')->pluck('mahasiswa_id'))
            ->whereDoesntHave('yudisium')
            ->with('programStudi')
            ->get()
            ->map(fn ($m) => (object) [
                'mahasiswa' => $m,
                'cek' => $this->yudisiumService->cekKelayakan($m),
            ]);

        return view('akademik.yudisium.index', [
            'kandidat' => $kandidat,
            'daftarYudisium' => Yudisium::with(['mahasiswa.programStudi', 'periode'])
                ->latest()
                ->paginate(25)
                ->withQueryString(),
        ]);
    }

    public function usulkan(Request $request, Mahasiswa $mahasiswa)
    {
        $periode = Periode::aktifSaatIni();
        abort_unless($periode, 404, 'Belum ada periode aktif.');

        try {
            $this->yudisiumService->usulkan($mahasiswa, $periode);
        } catch (YudisiumException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        return back()->with('sukses', "{$mahasiswa->nim} diusulkan yudisium.");
    }

    public function tetapkan(Request $request, Yudisium $yudisium)
    {
        $data = $request->validate([
            'nomor_sk' => ['required', 'string', 'max:100'],
            'tanggal_yudisium' => ['required', 'date'],
        ], [], ['nomor_sk' => 'nomor SK']);

        try {
            $this->yudisiumService->tetapkan($yudisium, $data['nomor_sk'], $data['tanggal_yudisium']);
        } catch (YudisiumException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        return back()->with('sukses', "Yudisium {$yudisium->mahasiswa->nim} ditetapkan — status mahasiswa kini lulus.");
    }

    public function wisuda(Request $request, Yudisium $yudisium)
    {
        $data = $request->validate([
            'tanggal_wisuda' => ['required', 'date'],
            'nomor_ijazah' => ['nullable', 'string', 'max:100'],
        ], [], ['tanggal_wisuda' => 'tanggal wisuda', 'nomor_ijazah' => 'nomor ijazah (PIN)']);

        if ($yudisium->status !== 'ditetapkan') {
            return back()->with('gagal', 'Tetapkan yudisium (SK) terlebih dahulu.');
        }

        $yudisium->update($data);

        return back()->with('sukses', "Data wisuda/ijazah {$yudisium->mahasiswa->nim} disimpan.");
    }
}

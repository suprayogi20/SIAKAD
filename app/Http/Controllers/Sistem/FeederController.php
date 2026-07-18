<?php

namespace App\Http\Controllers\Sistem;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\FeederSyncLog;
use App\Models\KelasKuliah;
use App\Models\KrsDetail;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MahasiswaSemester;
use App\Models\MataKuliah;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Services\Feeder\FeederClientInterface;
use App\Services\Feeder\FeederException;
use App\Services\Feeder\FeederSyncService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeederController extends Controller
{
    public function index(FeederClientInterface $klien)
    {
        $periodeId = request('periode_id') ?? Periode::aktifSaatIni()?->id;

        try {
            $statusKoneksi = $klien->tesKoneksi();
            $koneksiOk = true;
        } catch (FeederException $e) {
            $statusKoneksi = $e->getMessage();
            $koneksiOk = false;
        }

        // Pembanding: jumlah baris lokal vs yang sudah punya id_feeder
        $progres = [
            'prodi' => [ProgramStudi::count(), ProgramStudi::whereNotNull('id_feeder')->count()],
            'dosen' => [Dosen::whereNotNull('nidn')->count(), Dosen::whereNotNull('id_feeder')->count()],
            'kurikulum' => [Kurikulum::count(), Kurikulum::whereNotNull('id_feeder')->count()],
            'mata_kuliah' => [MataKuliah::count(), MataKuliah::whereNotNull('id_feeder')->count()],
            'mahasiswa' => [Mahasiswa::count(), Mahasiswa::whereNotNull('id_registrasi_feeder')->count()],
            'kelas' => [
                KelasKuliah::when($periodeId, fn ($q) => $q->where('periode_id', $periodeId))->count(),
                KelasKuliah::when($periodeId, fn ($q) => $q->where('periode_id', $periodeId))->whereNotNull('id_feeder')->count(),
            ],
            'peserta' => [
                KrsDetail::where('status', 'aktif')->whereHas('krs', fn ($q) => $q
                    ->when($periodeId, fn ($w) => $w->where('periode_id', $periodeId))->where('status', 'disetujui'))->count(),
                KrsDetail::where('status', 'aktif')->whereNotNull('id_feeder')->whereHas('krs', fn ($q) => $q
                    ->when($periodeId, fn ($w) => $w->where('periode_id', $periodeId)))->count(),
            ],
            'nilai' => [
                KrsDetail::where('status', 'aktif')->whereNotNull('nilai_huruf')->whereHas('krs', fn ($q) => $q
                    ->when($periodeId, fn ($w) => $w->where('periode_id', $periodeId)))->count(),
                null, // nilai tak menyimpan kunci terpisah — lihat log
            ],
            'akm' => [
                MahasiswaSemester::when($periodeId, fn ($q) => $q->where('periode_id', $periodeId))->count(),
                MahasiswaSemester::when($periodeId, fn ($q) => $q->where('periode_id', $periodeId))->whereNotNull('id_feeder')->count(),
            ],
        ];

        return view('sistem.feeder.index', [
            'koneksiOk' => $koneksiOk,
            'statusKoneksi' => $statusKoneksi,
            'driver' => config('services.feeder.driver', 'mock'),
            'entitas' => FeederSyncService::ENTITAS,
            'progres' => $progres,
            'periode' => Periode::orderByDesc('kode')->get(),
            'periodeId' => $periodeId,
            'log' => FeederSyncLog::with('user')
                ->when(request('hanya_gagal'), fn ($q) => $q->where('sukses', false))
                ->orderByDesc('id')
                ->paginate(30)
                ->withQueryString(),
        ]);
    }

    public function sinkron(Request $request, FeederSyncService $sync)
    {
        $data = $request->validate([
            'entitas' => ['required', Rule::in(array_keys(FeederSyncService::ENTITAS))],
            'periode_id' => ['nullable', 'exists:periode,id'],
        ]);

        $periode = isset($data['periode_id']) ? Periode::find($data['periode_id']) : null;

        try {
            $hasil = $sync->sinkron($data['entitas'], $periode, $request->user());
        } catch (FeederException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        $label = FeederSyncService::ENTITAS[$data['entitas']];

        return back()->with(
            $hasil['gagal'] > 0 ? 'gagal' : 'sukses',
            "Sinkron {$label}: {$hasil['sukses']} sukses, {$hasil['gagal']} gagal."
            .($hasil['gagal'] ? ' Lihat rincian di log bawah.' : '')
        );
    }
}

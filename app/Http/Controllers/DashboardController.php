<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\MahasiswaSemester;
use App\Models\Pembayaran;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\Tagihan;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Dashboard landing tunggal — kontennya menyesuaikan peran:
     * peran pengawasan (pimpinan/dekan/kaprodi) mendapat ringkasan
     * eksekutif; peran operasional/personal mendapat dashboard biasa.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        // Kaprodi/dekan/pimpinan: dashboard utama = ringkasan eksekutif.
        // Admin/BAAK tetap ke dashboard operasional (punya mahasiswa.kelola).
        if ($user->can('dashboard.eksekutif') && ! $user->can('mahasiswa.kelola')) {
            return $this->eksekutif($request);
        }

        return view('dashboard');
    }

    private function eksekutif(Request $request)
    {
        $ids = $request->user()->cakupanProdiIds(); // null = semua
        $periode = Periode::aktifSaatIni();

        $mhs = fn () => Mahasiswa::query()->when($ids !== null, fn ($q) => $q->whereIn('program_studi_id', $ids));

        $perProdi = ProgramStudi::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->withCount([
                'mahasiswa as aktif' => fn ($q) => $q->where('status', 'aktif'),
                'mahasiswa as lulus' => fn ($q) => $q->where('status', 'lulus'),
                'mahasiswa as total',
            ])
            ->orderByDesc('aktif')
            ->get();

        $ipkRata = MahasiswaSemester::query()
            ->whereIn('mahasiswa_id', $mhs()->pluck('id'))
            ->whereIn('id', function ($q) {
                $q->selectRaw('MAX(id)')->from('mahasiswa_semester')->groupBy('mahasiswa_id');
            })
            ->avg('ipk');

        $perStatus = $mhs()
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $keuangan = null;
        if ($request->user()->can('keuangan.lihat') && $periode) {
            $tagihanQuery = Tagihan::where('periode_id', $periode->id)
                ->when($ids !== null, fn ($q) => $q->whereHas('mahasiswa', fn ($w) => $w->whereIn('program_studi_id', $ids)));
            $keuangan = [
                'nilai' => (clone $tagihanQuery)->sum('total'),
                'terbayar' => Pembayaran::whereHas('tagihan', fn ($q) => $q->where('periode_id', $periode->id)
                    ->when($ids !== null, fn ($w) => $w->whereHas('mahasiswa', fn ($m) => $m->whereIn('program_studi_id', $ids))))->sum('nominal'),
                'lunas' => (clone $tagihanQuery)->where('status', 'lunas')->count(),
                'total_tagihan' => (clone $tagihanQuery)->count(),
            ];
        }

        return view('pimpinan.dashboard', [
            'periode' => $periode,
            'cakupan' => $request->user()->fakultas?->nama
                ?? ($request->user()->programStudi?->nama ?? 'Seluruh Universitas'),
            'totalAktif' => $mhs()->where('status', 'aktif')->count(),
            'totalLulus' => $mhs()->where('status', 'lulus')->count(),
            'totalDosen' => Dosen::where('is_aktif', true)
                ->when($ids !== null, fn ($q) => $q->whereIn('program_studi_id', $ids))->count(),
            'totalProdi' => $perProdi->count(),
            'ipkRata' => $ipkRata,
            'perProdi' => $perProdi,
            'perStatus' => $perStatus,
            'keuangan' => $keuangan,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\Tagihan;
use App\Services\KeuanganException;
use App\Services\KeuanganService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TagihanController extends Controller
{
    public function __construct(private KeuanganService $keuanganService) {}

    public function index()
    {
        $periodeId = request('periode_id') ?? Periode::aktifSaatIni()?->id;

        $dasar = Tagihan::when($periodeId, fn ($q) => $q->where('periode_id', $periodeId));

        return view('keuangan.tagihan.index', [
            'tagihan' => (clone $dasar)
                ->with(['mahasiswa.programStudi', 'periode'])
                ->when(request('status'), fn ($q, $s) => $q->where('status', $s))
                ->when(request('cari'), fn ($q, $cari) => $q->whereHas('mahasiswa', fn ($w) => $w
                    ->where('nama', 'ilike', "%{$cari}%")->orWhere('nim', 'like', "%{$cari}%")))
                ->orderBy('nomor')
                ->paginate(25)
                ->withQueryString(),
            'ringkasan' => [
                'total' => (clone $dasar)->count(),
                'lunas' => (clone $dasar)->where('status', 'lunas')->count(),
                'nominal' => (clone $dasar)->whereIn('status', ['belum_bayar', 'sebagian', 'lunas'])->sum('total'),
                'terbayar' => Pembayaran::whereHas('tagihan', fn ($q) => $q
                    ->when($periodeId, fn ($w) => $w->where('periode_id', $periodeId)))->sum('nominal'),
            ],
            'periode' => Periode::orderByDesc('kode')->get(),
            'periodeId' => $periodeId,
            'programStudi' => ProgramStudi::where('is_aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'periode_id' => ['required', 'exists:periode,id'],
            'jatuh_tempo' => ['required', 'date', 'after:today'],
            'program_studi_id' => ['nullable', 'exists:program_studi,id'],
            'angkatan' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ], [], ['periode_id' => 'periode', 'jatuh_tempo' => 'jatuh tempo']);

        $hasil = $this->keuanganService->generateTagihan(
            Periode::findOrFail($data['periode_id']),
            $data['jatuh_tempo'],
            $data['program_studi_id'] ?? null,
            $data['angkatan'] ?? null,
        );

        return back()->with('sukses',
            "Tagihan dibuat untuk {$hasil['dibuat']} mahasiswa"
            .($hasil['dilewati'] ? " ({$hasil['dilewati']} dilewati karena tidak ada tarif yang cocok)" : '').'.');
    }

    public function show(Tagihan $tagihan)
    {
        $tagihan->load(['mahasiswa.programStudi', 'periode', 'detail.jenisBiaya', 'pembayaran.pencatat']);

        return view('keuangan.tagihan.show', ['tagihan' => $tagihan]);
    }

    public function bayar(Request $request, Tagihan $tagihan)
    {
        $data = $request->validate([
            'nominal' => ['required', 'integer', 'min:1'],
            'metode' => ['required', Rule::in(['tunai', 'transfer', 'virtual_account', 'lainnya'])],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'referensi' => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->keuanganService->catatPembayaran(
                $tagihan, (int) $data['nominal'], $data['metode'], $data['tanggal'],
                $request->user(), $data['referensi'] ?? null, $data['keterangan'] ?? null,
            );
        } catch (KeuanganException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        return back()->with('sukses', 'Pembayaran dicatat. Status tagihan: '.str_replace('_', ' ', $tagihan->fresh()->status).'.');
    }

    public function potongan(Request $request, Tagihan $tagihan)
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'nominal' => ['required', 'integer', 'min:1'],
        ], [], ['nama' => 'nama potongan']);

        try {
            $this->keuanganService->tambahPotongan($tagihan, $data['nama'], (int) $data['nominal']);
        } catch (KeuanganException $e) {
            return back()->with('gagal', $e->getMessage());
        }

        return back()->with('sukses', 'Potongan ditambahkan.');
    }
}

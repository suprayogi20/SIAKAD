<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Akademik\MahasiswaRequest;
use App\Models\Mahasiswa;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Services\MahasiswaService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MahasiswaController extends Controller
{
    public function __construct(private MahasiswaService $mahasiswaService) {}

    public function index()
    {
        return view('akademik.mahasiswa.index', [
            'mahasiswa' => Mahasiswa::with(['programStudi', 'dosenPa'])
                ->when(request('cari'), fn ($q, $cari) => $q->where(fn ($w) => $w
                    ->where('nama', 'ilike', "%{$cari}%")
                    ->orWhere('nim', 'like', "%{$cari}%")))
                ->when(request('program_studi_id'), fn ($q, $id) => $q->where('program_studi_id', $id))
                ->when(request('angkatan'), fn ($q, $th) => $q->where('angkatan', $th))
                ->when(request('status'), fn ($q, $s) => $q->where('status', $s))
                ->orderBy('nim')
                ->paginate(25)
                ->withQueryString(),
            'programStudi' => ProgramStudi::where('is_aktif', true)->orderBy('nama')->get(),
        ]);
    }

    public function store(MahasiswaRequest $request)
    {
        $this->mahasiswaService->buatDenganAkun($request->validated());

        return back()->with('sukses', 'Mahasiswa berhasil ditambahkan beserta akun login-nya (username = NIM, password awal = tanggal lahir ddmmyyyy).');
    }

    public function update(MahasiswaRequest $request, Mahasiswa $mahasiswa)
    {
        $mahasiswa->update($request->validated());

        return back()->with('sukses', 'Data mahasiswa berhasil diperbarui.');
    }

    /** Ubah status mahasiswa (cuti, aktif kembali, DO, dsb.) dengan pencatatan SK. */
    public function ubahStatus(Request $request, Mahasiswa $mahasiswa)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['aktif', 'cuti', 'nonaktif', 'drop_out', 'undur_diri', 'pindah', 'meninggal'])],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string'],
        ]);

        if ($data['status'] === $mahasiswa->status) {
            return back()->with('gagal', 'Status baru sama dengan status saat ini.');
        }

        $mahasiswa->statusLog()->create([
            'periode_id' => Periode::aktifSaatIni()?->id,
            'status_lama' => $mahasiswa->status,
            'status_baru' => $data['status'],
            'nomor_sk' => $data['nomor_sk'] ?? null,
            'tanggal_sk' => $data['tanggal_sk'] ?? null,
            'keterangan' => $data['keterangan'] ?? null,
            'diubah_oleh' => $request->user()->id,
        ]);

        $mahasiswa->update(['status' => $data['status']]);

        return back()->with('sukses', "Status mahasiswa {$mahasiswa->nim} berubah menjadi {$data['status']}.");
    }
}

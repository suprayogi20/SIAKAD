<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Concerns\MembatasiCakupanProdi;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Pengaturan;
use App\Models\Ruang;
use App\Models\SkalaNilai;
use App\Models\TugasAkhir;
use Illuminate\Http\Request;

class TugasAkhirController extends Controller
{
    use MembatasiCakupanProdi;

    public function index()
    {
        return view('akademik.tugas-akhir.index', [
            'daftarTa' => $this->batasiProdiRelasi(TugasAkhir::query(), 'mahasiswa')
                ->with(['mahasiswa.programStudi', 'pembimbing1', 'pembimbing2', 'penguji1', 'ruangSidang'])
                ->withCount(['bimbingan as bimbingan_valid' => fn ($q) => $q->where('is_disetujui', true)])
                ->when(request('status'), fn ($q, $s) => $q->where('status', $s))
                ->when(request('cari'), fn ($q, $cari) => $q->whereHas('mahasiswa', fn ($w) => $w
                    ->where('nama', 'ilike', "%{$cari}%")->orWhere('nim', 'like', "%{$cari}%")))
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'dosen' => Dosen::where('is_aktif', true)->orderBy('nama')->get(),
            'ruang' => Ruang::where('is_aktif', true)->orderBy('kode')->get(),
            'programStudi' => $this->prodiCakupan(),
            'minBimbingan' => (int) Pengaturan::nilai('min_bimbingan_sidang', 8),
        ]);
    }

    /** Pastikan TA milik mahasiswa dalam cakupan pengguna. */
    private function pastikanBolehTa(TugasAkhir $ta): void
    {
        $this->pastikanBolehProdi($ta->mahasiswa->program_studi_id);
    }

    /** Setujui judul + plot pembimbing → status bimbingan. */
    public function setujui(Request $request, TugasAkhir $ta)
    {
        $this->pastikanBolehTa($ta);

        $data = $request->validate([
            'pembimbing1_id' => ['required', 'exists:dosen,id'],
            'pembimbing2_id' => ['nullable', 'exists:dosen,id', 'different:pembimbing1_id'],
        ], [], ['pembimbing1_id' => 'pembimbing 1']);

        if ($ta->status !== 'diajukan') {
            return back()->with('gagal', 'Hanya pengajuan berstatus diajukan yang bisa disetujui.');
        }

        $ta->update($data + ['status' => 'bimbingan']);

        return back()->with('sukses', "Judul {$ta->mahasiswa->nim} disetujui — status bimbingan.");
    }

    /** Jadwalkan sidang + plot penguji. */
    public function jadwalkanSidang(Request $request, TugasAkhir $ta)
    {
        $this->pastikanBolehTa($ta);
        $data = $request->validate([
            'jadwal_sidang' => ['required', 'date', 'after:now'],
            'ruang_sidang_id' => ['nullable', 'exists:ruang,id'],
            'penguji1_id' => ['required', 'exists:dosen,id'],
            'penguji2_id' => ['nullable', 'exists:dosen,id', 'different:penguji1_id'],
        ], [], ['penguji1_id' => 'penguji 1', 'jadwal_sidang' => 'jadwal sidang']);

        if (! in_array($ta->status, ['bimbingan', 'revisi'], true)) {
            return back()->with('gagal', 'Sidang hanya untuk TA berstatus bimbingan/revisi.');
        }

        $minBimbingan = (int) Pengaturan::nilai('min_bimbingan_sidang', 8);
        $valid = $ta->bimbingan()->where('is_disetujui', true)->count();
        if ($valid < $minBimbingan) {
            return back()->with('gagal', "Bimbingan tervalidasi baru {$valid}× — minimal {$minBimbingan}× untuk sidang.");
        }

        $ta->update($data + ['status' => 'sidang']);

        return back()->with('sukses', "Sidang {$ta->mahasiswa->nim} dijadwalkan.");
    }

    /** Input hasil sidang → selesai (lulus sidang) atau revisi. */
    public function hasilSidang(Request $request, TugasAkhir $ta)
    {
        $this->pastikanBolehTa($ta);
        $data = $request->validate([
            'nilai_sidang' => ['required', 'numeric', 'min:0', 'max:100'],
            'keputusan' => ['required', 'in:selesai,revisi'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [], ['nilai_sidang' => 'nilai sidang']);

        if ($ta->status !== 'sidang') {
            return back()->with('gagal', 'TA belum berstatus sidang.');
        }

        $skala = SkalaNilai::konversi((float) $data['nilai_sidang'], $ta->mahasiswa->program_studi_id);

        $ta->update([
            'nilai_sidang' => $data['nilai_sidang'],
            'nilai_huruf' => $skala?->huruf,
            'status' => $data['keputusan'],
            'catatan' => $data['catatan'] ?? null,
        ]);

        return back()->with('sukses', $data['keputusan'] === 'selesai'
            ? "Sidang {$ta->mahasiswa->nim} selesai — nilai {$skala?->huruf}."
            : "TA {$ta->mahasiswa->nim} dikembalikan untuk revisi.");
    }
}

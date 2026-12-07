<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Concerns\MembatasiCakupanProdi;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\KelasJadwal;
use App\Models\KelasKuliah;
use App\Models\Kurikulum;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Periode;
use App\Models\Ruang;
use App\Models\Yudisium;
use App\Services\EdomService;
use App\Services\TracerStudyService;
use Illuminate\Http\Request;

class AkreditasiController extends Controller
{
    use MembatasiCakupanProdi;

    /**
     * Dashboard monitoring internal untuk kesiapan akreditasi — HANYA metrik
     * yang benar-benar bisa dihitung dari data SIAKAD, dikelompokkan per
     * nomor kriteria BAN-PT (instrumen 9 kriteria). Ini BUKAN dokumen LKPS
     * resmi siap-submit — kriteria yang datanya tidak ada di SIAKAD (VMTS,
     * tata pamong/kerjasama, penelitian, pengabdian) ditandai eksplisit
     * sebagai di luar cakupan, bukan ditebak/dipalsukan.
     */
    public function index(Request $request, EdomService $edom, TracerStudyService $tracer)
    {
        $ids = $request->user()->cakupanProdiIds();
        $periode = Periode::aktifSaatIni();

        $mhs = fn () => Mahasiswa::query()->when($ids !== null, fn ($q) => $q->whereIn('program_studi_id', $ids));
        $dosenQuery = fn () => Dosen::query()->when($ids !== null, fn ($q) => $q->whereIn('program_studi_id', $ids));

        // ===== Kriteria 3 — Mahasiswa =====
        $totalMahasiswa = $mhs()->count();
        $totalAktif = $mhs()->where('status', 'aktif')->count();
        $jumlahAngkatan = $mhs()->distinct('angkatan')->count('angkatan');
        $perStatus = $mhs()->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        // ===== Kriteria 4 — Sumber Daya Manusia =====
        $totalDosenAktif = $dosenQuery()->where('is_aktif', true)->count();
        $dtpsCount = $dosenQuery()->where('is_aktif', true)->where('status_kepegawaian', 'tetap')->count();
        $rasioDtps = $dtpsCount > 0 ? round($totalAktif / $dtpsCount, 1) : null;

        $jabatanLabel = ['Asisten Ahli', 'Lektor', 'Lektor Kepala', 'Guru Besar'];
        $jabatanFungsional = $dosenQuery()->where('is_aktif', true)
            ->selectRaw('coalesce(jabatan_fungsional, ?) as jabatan, count(*) as jumlah', ['Belum Ada Jabatan'])
            ->groupBy('jabatan')->pluck('jumlah', 'jabatan');
        $guruBesarLektorKepala = ($jabatanFungsional['Lektor Kepala'] ?? 0) + ($jabatanFungsional['Guru Besar'] ?? 0);
        $pctGuruBesarLektorKepala = $totalDosenAktif ? round($guruBesarLektorKepala / $totalDosenAktif * 100) : 0;

        $pendidikanTerakhir = $dosenQuery()->where('is_aktif', true)
            ->selectRaw('coalesce(pendidikan_terakhir, ?) as jenjang, count(*) as jumlah', ['Belum Diisi'])
            ->groupBy('jenjang')->pluck('jumlah', 'jenjang');
        $pctDoktor = $totalDosenAktif ? round(($pendidikanTerakhir['S3'] ?? 0) / $totalDosenAktif * 100) : 0;

        // ===== Kriteria 5 — Sarana & Prasarana (hanya ruang kelas; anggaran institusi tidak ada di SIAKAD) =====
        $totalRuang = Ruang::where('is_aktif', true)->count();
        $totalKapasitasRuang = Ruang::where('is_aktif', true)->sum('kapasitas');
        $ruangTerpakaiProdi = $periode ? KelasJadwal::whereHas('kelasKuliah', fn ($q) => $q->where('periode_id', $periode->id)
            ->when($ids !== null, fn ($w) => $w->whereIn('program_studi_id', $ids)))
            ->distinct('ruang_id')->whereNotNull('ruang_id')->count('ruang_id') : 0;

        // ===== Kriteria 6 — Pendidikan =====
        $kurikulumAktif = $this->batasiProdi(Kurikulum::query())->where('is_aktif', true)->get();
        $mkAktif = $this->batasiProdiRelasi(MataKuliah::query(), 'kurikulum')->where('is_aktif', true)
            ->withCount('cpmk')->with('rps')->get();
        $mkPunyaObe = $mkAktif->filter(fn ($mk) => $mk->cpmk_count > 0)->count();
        $mkRpsLengkap = $mkAktif->filter(fn ($mk) => $mk->rps->count() >= 14)->count();

        $kelasPeriode = $periode ? $this->batasiProdi(KelasKuliah::query())->where('periode_id', $periode->id)
            ->withCount('pertemuan')->get() : collect();
        $pctRealisasiPerkuliahan = $kelasPeriode->sum('jumlah_pertemuan_rencana') > 0
            ? round($kelasPeriode->sum('pertemuan_count') / $kelasPeriode->sum('jumlah_pertemuan_rencana') * 100)
            : null;

        $skorEdomPerKelas = $kelasPeriode->map(fn ($k) => $edom->hasilKelas($k)->rataKeseluruhan)->filter(fn ($s) => $s !== null);
        $rataEdom = $skorEdomPerKelas->isNotEmpty() ? round($skorEdomPerKelas->avg(), 2) : null;

        // ===== Kriteria 9 — Luaran & Capaian Tridarma =====
        $yudisiumScoped = Yudisium::where('status', 'ditetapkan')
            ->whereHas('mahasiswa', fn ($q) => $q->when($ids !== null, fn ($w) => $w->whereIn('program_studi_id', $ids)))
            ->get();
        $ipkRataLulusan = $yudisiumScoped->isNotEmpty() ? round($yudisiumScoped->avg('ipk_final'), 2) : null;
        $predikatDist = $yudisiumScoped->countBy(fn ($y) => $y->predikat ?? 'Belum Ditetapkan');
        $ringkasanTracer = $tracer->ringkasan($ids);

        $cakupan = $request->user()->fakultas?->nama ?? ($request->user()->programStudi?->nama ?? 'Seluruh Universitas');

        return view('akademik.akreditasi.index', compact(
            'cakupan', 'periode', 'totalMahasiswa', 'totalAktif', 'jumlahAngkatan', 'perStatus',
            'totalDosenAktif', 'dtpsCount', 'rasioDtps', 'jabatanFungsional', 'jabatanLabel',
            'pctGuruBesarLektorKepala', 'pendidikanTerakhir', 'pctDoktor',
            'totalRuang', 'totalKapasitasRuang', 'ruangTerpakaiProdi',
            'kurikulumAktif', 'mkAktif', 'mkPunyaObe', 'mkRpsLengkap', 'pctRealisasiPerkuliahan', 'rataEdom',
            'yudisiumScoped', 'ipkRataLulusan', 'predikatDist', 'ringkasanTracer'
        ));
    }
}

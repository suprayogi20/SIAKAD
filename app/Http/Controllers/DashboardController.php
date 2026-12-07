<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DokumenPengajuan;
use App\Models\Dosen;
use App\Models\Gedung;
use App\Models\KalenderAkademik;
use App\Models\KelasDosen;
use App\Models\KelasJadwal;
use App\Models\KelasKuliah;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Mahasiswa;
use App\Models\MahasiswaSemester;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Pengumuman;
use App\Models\Periode;
use App\Models\ProgramStudi;
use App\Models\Ruang;
use App\Models\Tagihan;
use App\Models\TugasAkhir;
use App\Models\Yudisium;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /**
     * Dashboard landing tunggal — kontennya menyesuaikan peran:
     * peran pengawasan (pimpinan/dekan/kaprodi) mendapat ringkasan
     * eksekutif; admin/BAAK mendapat dashboard operasional lengkap;
     * dosen/mahasiswa mendapat dashboard personal (dirender di view).
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $pengumuman = Pengumuman::untukPengguna($user)->latest()->take(5)->get();

        // Kaprodi/dekan/pimpinan: dashboard utama = ringkasan eksekutif.
        // Admin/BAAK tetap ke dashboard operasional (punya mahasiswa.kelola).
        if ($user->can('dashboard.eksekutif') && ! $user->can('mahasiswa.kelola')) {
            return $this->eksekutif($request);
        }

        if ($user->can('mahasiswa.kelola')) {
            return view('dashboard', ['admin' => $this->dataAdmin(), 'pengumuman' => $pengumuman]);
        }

        if ($user->can('nilai.input') && $user->dosen) {
            return view('dashboard', ['dsn' => $this->dataDosen($user->dosen), 'pengumuman' => $pengumuman]);
        }

        if ($user->mahasiswa) {
            return view('dashboard', ['mhs' => $this->dataMahasiswa($user->mahasiswa), 'pengumuman' => $pengumuman]);
        }

        return view('dashboard', ['pengumuman' => $pengumuman]);
    }

    /** Kumpulkan seluruh data dashboard dosen dari data nyata. */
    private function dataDosen(Dosen $dosen): array
    {
        $periode = Periode::aktifSaatIni();
        $ambang = (int) Pengaturan::nilai('syarat_kehadiran_ujian', 75);

        $kelasList = $periode ? KelasKuliah::whereHas('dosen', fn ($q) => $q->where('dosen_id', $dosen->id))
            ->where('periode_id', $periode->id)
            ->with(['mataKuliah', 'jadwal.ruang', 'peserta.presensi'])
            ->withCount([
                'peserta as jumlah_dinilai' => fn ($q) => $q->where('status', 'aktif')
                    ->where(fn ($w) => $w->whereNotNull('nilai_huruf')->orWhereNotNull('nilai_status')),
                'peserta as jumlah_aktif' => fn ($q) => $q->where('status', 'aktif'),
            ])
            ->get() : collect();

        $kelasLengkap = $kelasList->filter(fn ($k) => $k->jumlah_aktif > 0 && $k->jumlah_dinilai >= $k->jumlah_aktif)->count();
        $kelasBelumInput = $kelasList->count() - $kelasLengkap;

        $rerataKehadiranPerKelas = $kelasList->map(function ($k) {
            $peserta = $k->peserta->where('status', 'aktif');
            $hadir = $peserta->sum(fn ($d) => $d->presensi->where('status', 'hadir')->count());
            $total = $peserta->sum(fn ($d) => $d->presensi->count());

            return (object) [
                'nama' => $k->mataKuliah->nama.' '.$k->nama,
                'persen' => $total > 0 ? (int) round($hadir / $total * 100) : 100,
            ];
        });
        $rerataKehadiran = $rerataKehadiranPerKelas->isNotEmpty() ? (int) round($rerataKehadiranPerKelas->avg('persen')) : 0;

        $mahasiswaWaliAktif = $dosen->mahasiswaWali()->where('status', 'aktif');
        $bebanSks = $periode ? KelasDosen::where('dosen_id', $dosen->id)
            ->whereHas('kelasKuliah', fn ($q) => $q->where('periode_id', $periode->id))->sum('sks_diampu') : 0;
        $krsWaliTertunda = $periode ? Krs::where('periode_id', $periode->id)->where('status', 'diajukan')
            ->whereHas('mahasiswa', fn ($q) => $q->where('dosen_pa_id', $dosen->id))->count() : 0;

        $bimbinganAktif = TugasAkhir::where(fn ($q) => $q->where('pembimbing1_id', $dosen->id)->orWhere('pembimbing2_id', $dosen->id))
            ->whereNotIn('status', ['selesai', 'dibatalkan'])->count();

        $hariIni = now()->dayOfWeekIso;
        $jam = now()->format('H:i:s');
        $jadwalHariIni = $kelasList
            ->flatMap(fn ($k) => $k->jadwal->map(fn ($j) => (object) ['jadwal' => $j, 'kelas' => $k]))
            ->filter(fn ($r) => (int) $r->jadwal->hari === $hariIni)
            ->sortBy(fn ($r) => $r->jadwal->jam_mulai)->values()
            ->map(function ($r) use ($jam) {
                $live = $jam >= $r->jadwal->jam_mulai && $jam <= $r->jadwal->jam_selesai;
                if ($live) {
                    [$bg, $fg, $label] = ['#FEF1E6', '#DD650F', 'Berlangsung'];
                } elseif ($r->kelas->mode_kuliah === 'online') {
                    [$bg, $fg, $label] = ['#E6F3EC', '#2B8759', 'Online'];
                } else {
                    [$bg, $fg, $label] = ['#EAF0F7', '#1A4F8A', ucfirst($r->kelas->mode_kuliah)];
                }

                return (object) [
                    'mulai' => substr($r->jadwal->jam_mulai, 0, 5), 'selesai' => substr($r->jadwal->jam_selesai, 0, 5),
                    'judul' => $r->kelas->mataKuliah->nama.' '.$r->kelas->nama,
                    'meta' => ($r->jadwal->ruang ? "Ruang {$r->jadwal->ruang->kode}" : 'Online')." · {$r->kelas->jumlah_peserta} mhs",
                    'live' => $live, 'tag' => $label, 'bg' => $bg, 'fg' => $fg,
                ];
            });

        $totalMahasiswaDiampu = $kelasList->sum('jumlah_aktif');

        $perwalian = $mahasiswaWaliAktif->with(['krs' => fn ($q) => $periode ? $q->where('periode_id', $periode->id) : $q])
            ->get()
            ->map(function ($m) use ($periode) {
                $krs = $periode ? $m->krs->firstWhere('periode_id', $periode->id) : null;
                $status = $krs?->status ?? 'belum_krs';
                $meta = [
                    'diajukan' => ['Perlu Review', '#FEF1E6', '#DD650F', 0],
                    'disetujui' => ['Disetujui', '#E6F3EC', '#2B8759', 2],
                    'revisi' => ['Revisi', '#FEF1E6', '#DD650F', 1],
                    'draft' => ['Draft', '#F2F2EE', '#5B6B7E', 3],
                    'belum_krs' => ['Belum KRS', '#F2F2EE', '#5B6B7E', 4],
                ][$status];
                $inisial = collect(explode(' ', $m->nama))->map(fn ($s) => mb_substr($s, 0, 1))->take(2)->implode('');

                return (object) ['inisial' => mb_strtoupper($inisial), 'nama' => $m->nama, 'nim' => $m->nim, 'tag' => $meta[0], 'bg' => $meta[1], 'fg' => $meta[2], 'urutan' => $meta[3], 'krsId' => $krs?->id];
            })
            ->sortBy('urutan')->take(3)->values();

        $bimbinganList = TugasAkhir::where(fn ($q) => $q->where('pembimbing1_id', $dosen->id)->orWhere('pembimbing2_id', $dosen->id))
            ->whereNotIn('status', ['selesai', 'dibatalkan'])
            ->with('mahasiswa')->latest()->take(3)->get()
            ->map(function ($ta) {
                $meta = [
                    'diajukan' => ['Diajukan', '#EAF0F7', '#1A4F8A'], 'bimbingan' => ['Bimbingan', '#EAF0F7', '#1A4F8A'],
                    'sidang' => ['Siap Sidang', '#E6F3EC', '#2B8759'], 'revisi' => ['Revisi', '#FEF1E6', '#DD650F'],
                ][$ta->status] ?? ['—', '#F2F2EE', '#5B6B7E'];

                return (object) ['tahap' => mb_strtoupper(mb_substr($ta->status, 0, 4)), 'nama' => $ta->mahasiswa->nama, 'judul' => $ta->judul, 'tag' => $meta[0], 'bg' => $meta[1], 'fg' => $meta[2]];
            });

        $tenggat = collect();
        if ($periode) {
            $tenggat = $tenggat->concat(
                KalenderAkademik::where('periode_id', $periode->id)
                    ->whereIn('kegiatan', ['krs', 'perubahan_krs', 'input_nilai', 'uts', 'uas'])
                    ->where('mulai', '>=', now())->orderBy('mulai')->limit(3)->get()
                    ->map(fn ($k) => (object) ['tanggal' => $k->mulai, 'judul' => self::labelKegiatan($k->kegiatan), 'sub' => $k->keterangan ?: 'Kalender Akademik'])
            );
        }
        $tenggat = $tenggat->concat(
            TugasAkhir::where(fn ($q) => $q->where('pembimbing1_id', $dosen->id)->orWhere('pembimbing2_id', $dosen->id)
                ->orWhere('penguji1_id', $dosen->id)->orWhere('penguji2_id', $dosen->id))
                ->whereNotNull('jadwal_sidang')->where('jadwal_sidang', '>=', now())
                ->with('mahasiswa')->get()
                ->map(fn ($ta) => (object) ['tanggal' => $ta->jadwal_sidang, 'judul' => 'Sidang tugas akhir — '.$ta->mahasiswa->nama, 'sub' => $ta->judul])
        );
        $tenggat = $tenggat->sortBy('tanggal')->take(3)->values()
            ->map(fn ($d) => (object) [...(array) $d, 'bulan' => mb_strtoupper(Carbon::parse($d->tanggal)->translatedFormat('M')), 'tanggalHari' => Carbon::parse($d->tanggal)->format('d')]);

        return [
            'periode' => $periode,
            'jumlahKelas' => $kelasList->count(),
            'mahasiswaWaliCount' => $mahasiswaWaliAktif->count(),
            'kelasBelumInput' => $kelasBelumInput,
            'kelasLengkap' => $kelasLengkap,
            'bimbinganAktif' => $bimbinganAktif,
            'totalMahasiswaDiampu' => $totalMahasiswaDiampu,
            'rerataKehadiran' => $rerataKehadiran,
            'bebanSks' => $bebanSks,
            'krsWaliTertunda' => $krsWaliTertunda,
            'jadwalHariIni' => $jadwalHariIni,
            'kelasKehadiran' => $rerataKehadiranPerKelas,
            'ambang' => $ambang,
            'perwalian' => $perwalian,
            'bimbingan' => $bimbinganList,
            'tenggat' => $tenggat,
        ];
    }

    /** Kumpulkan seluruh data dashboard mahasiswa dari data nyata. */
    private function dataMahasiswa(Mahasiswa $mahasiswa): array
    {
        $periode = Periode::aktifSaatIni();
        $ambang = (int) Pengaturan::nilai('syarat_kehadiran_ujian', 75);
        $sksLulus = $mahasiswa->kurikulum->sks_lulus;

        $riwayat = $mahasiswa->semester()->with('periode')->get()
            ->sortBy(fn ($s) => $s->periode->kode)->values();
        $akmTerakhir = $riwayat->last();
        $akmSebelumnya = $riwayat->count() > 1 ? $riwayat[$riwayat->count() - 2] : null;

        $krsAktif = $periode ? $mahasiswa->krs()->where('periode_id', $periode->id)
            ->with([
                'detail' => fn ($q) => $q->where('status', 'aktif'),
                'detail.kelasKuliah.mataKuliah',
                'detail.kelasKuliah.jadwal.ruang',
                'detail.kelasKuliah.dosen.dosen',
                'detail.presensi',
            ])->first() : null;
        $detailAktif = $krsAktif ? $krsAktif->detail : collect();

        $hadir = $detailAktif->sum(fn ($d) => $d->presensi->where('status', 'hadir')->count());
        $totalPresensi = $detailAktif->sum(fn ($d) => $d->presensi->count());
        $kehadiranPct = $totalPresensi > 0 ? (int) round($hadir / $totalPresensi * 100) : 100;

        $tagihan = $periode ? $mahasiswa->tagihan()->where('periode_id', $periode->id)->first() : null;

        $peerIds = Mahasiswa::where('program_studi_id', $mahasiswa->program_studi_id)
            ->where('angkatan', $mahasiswa->angkatan)->pluck('id');
        $peringkat = MahasiswaSemester::whereIn('mahasiswa_id', $peerIds)
            ->whereIn('id', function ($q) use ($peerIds) {
                $q->selectRaw('MAX(id)')->from('mahasiswa_semester')->whereIn('mahasiswa_id', $peerIds)->groupBy('mahasiswa_id');
            })
            ->orderByDesc('ipk')->pluck('mahasiswa_id')->values();
        $rank = $peringkat->search($mahasiswa->id);

        $sksTotal = (int) ($akmTerakhir->sks_total ?? 0);
        $sisaSks = max(0, $sksLulus - $sksTotal);
        $semesterLagi = $sisaSks > 0 ? (int) ceil($sisaSks / 20) : 0;
        $sksSemesterIni = $detailAktif->sum(fn ($d) => $d->kelasKuliah->mataKuliah->sks_total);

        $hariIni = now()->dayOfWeekIso;
        $jam = now()->format('H:i:s');
        $jadwalHariIni = $detailAktif
            ->flatMap(fn ($d) => $d->kelasKuliah->jadwal->map(fn ($j) => (object) ['jadwal' => $j, 'kelas' => $d->kelasKuliah]))
            ->filter(fn ($r) => (int) $r->jadwal->hari === $hariIni)
            ->sortBy(fn ($r) => $r->jadwal->jam_mulai)->values()
            ->map(function ($r) use ($jam) {
                $live = $jam >= $r->jadwal->jam_mulai && $jam <= $r->jadwal->jam_selesai;
                if ($live) {
                    [$bg, $fg, $label] = ['#FEF1E6', '#DD650F', 'Berlangsung'];
                } elseif ($r->kelas->mode_kuliah === 'online') {
                    [$bg, $fg, $label] = ['#E6F3EC', '#2B8759', 'Online'];
                } else {
                    [$bg, $fg, $label] = ['#EAF0F7', '#1A4F8A', ucfirst($r->kelas->mode_kuliah)];
                }
                $dosen = $r->kelas->dosen->map(fn ($kd) => $kd->dosen->nama)->implode(', ');

                return (object) [
                    'mulai' => substr($r->jadwal->jam_mulai, 0, 5), 'selesai' => substr($r->jadwal->jam_selesai, 0, 5),
                    'judul' => $r->kelas->mataKuliah->nama,
                    'meta' => ($r->jadwal->ruang ? "Ruang {$r->jadwal->ruang->kode}" : 'Online').($dosen ? " · {$dosen}" : ''),
                    'live' => $live, 'tag' => $label, 'bg' => $bg, 'fg' => $fg,
                ];
            });

        $tren = $riwayat->slice(-6)->values()->map(fn ($s, $i) => (object) [
            'label' => 'S'.($i + 1),
            'tinggi' => max(8, (int) round((float) $s->ips / 4 * 90)),
            'aktif' => $i === $riwayat->slice(-6)->count() - 1,
        ]);

        $rekapKehadiran = $detailAktif->map(fn ($d) => (object) [
            'nama' => $d->kelasKuliah->mataKuliah->nama,
            'persen' => $d->persentaseKehadiran(),
            'memenuhi' => $d->persentaseKehadiran() >= $ambang,
        ])->values();

        $ta = TugasAkhir::where('mahasiswa_id', $mahasiswa->id)->whereNot('status', 'dibatalkan')
            ->with(['pembimbing1', 'bimbingan'])->latest()->first();
        $progresTa = ['diajukan' => 15, 'bimbingan' => 45, 'sidang' => 75, 'revisi' => 85, 'selesai' => 100][$ta->status ?? ''] ?? null;
        $bimbinganTerakhir = $ta?->bimbingan->last();

        $tunggak = $tagihan && in_array($tagihan->status, ['belum_bayar', 'sebagian'], true);
        $layakUjian = $rekapKehadiran->isNotEmpty() && $rekapKehadiran->every(fn ($r) => $r->memenuhi);

        $tenggat = collect();
        if ($periode) {
            $tenggat = $tenggat->concat(
                KalenderAkademik::where('periode_id', $periode->id)->where('mulai', '>=', now())
                    ->orderBy('mulai')->limit(3)->get()
                    ->map(fn ($k) => (object) [
                        'tanggal' => $k->mulai, 'judul' => self::labelKegiatan($k->kegiatan),
                        'sub' => $k->keterangan ?: 'Kalender Akademik', 'tag' => 'Agenda',
                    ])
            );
        }
        if ($tagihan && $tagihan->status !== 'lunas') {
            $tenggat->push((object) [
                'tanggal' => $tagihan->jatuh_tempo, 'judul' => 'Jatuh tempo pembayaran SPP',
                'sub' => 'Rp '.number_format($tagihan->total, 0, ',', '.'), 'tag' => 'SPP',
            ]);
        }
        if ($ta && $ta->jadwal_sidang) {
            $tenggat->push((object) ['tanggal' => $ta->jadwal_sidang, 'judul' => 'Sidang tugas akhir', 'sub' => $ta->judul, 'tag' => 'Sidang']);
        }
        $tenggat = $tenggat->filter(fn ($d) => Carbon::parse($d->tanggal)->isFuture())
            ->sortBy('tanggal')->take(3)->values()
            ->map(fn ($d) => (object) [...(array) $d, 'bulan' => mb_strtoupper(Carbon::parse($d->tanggal)->translatedFormat('M')), 'tanggalHari' => Carbon::parse($d->tanggal)->format('d')]);

        return [
            'periode' => $periode,
            'ipk' => $akmTerakhir?->ipk,
            'ipkDelta' => ($akmTerakhir && $akmSebelumnya) ? round($akmTerakhir->ipk - $akmSebelumnya->ipk, 2) : null,
            'sksTotal' => $sksTotal,
            'sksLulus' => $sksLulus,
            'kehadiranPct' => $kehadiranPct,
            'hadir' => $hadir,
            'totalPresensi' => $totalPresensi,
            'tagihan' => $tagihan,
            'ipsTerakhir' => $akmTerakhir?->ips,
            'periodeIps' => $akmTerakhir?->periode,
            'rank' => $rank === false ? null : $rank + 1,
            'totalPeer' => $peringkat->count(),
            'semesterLagi' => $semesterLagi,
            'sisaSks' => $sisaSks,
            'sksSemesterIni' => $sksSemesterIni,
            'sksMaks' => $krsAktif->sks_maks ?? null,
            'jadwalHariIni' => $jadwalHariIni,
            'tren' => $tren,
            'rekapKehadiran' => $rekapKehadiran,
            'ambang' => $ambang,
            'ta' => $ta,
            'progresTa' => $progresTa,
            'bimbinganTerakhir' => $bimbinganTerakhir,
            'tunggak' => $tunggak,
            'layakUjian' => $layakUjian,
            'tenggat' => $tenggat,
        ];
    }

    /** Kumpulkan seluruh data dashboard admin/BAAK dari data nyata. */
    private function dataAdmin(): array
    {
        $periode = Periode::aktifSaatIni();
        $totalProdi = ProgramStudi::where('is_aktif', true)->count();

        $totalMahasiswa = Mahasiswa::count();
        $mahasiswaAktif = Mahasiswa::where('status', 'aktif')->count();
        $totalDosen = Dosen::count();
        $dosenAktif = Dosen::where('is_aktif', true)->count();

        $totalKelas = $periode ? KelasKuliah::where('periode_id', $periode->id)->count() : 0;
        $kelasTerisi = $periode ? KelasKuliah::where('periode_id', $periode->id)->where('jumlah_peserta', '>', 0)->count() : 0;

        $totalKrs = $periode ? Krs::where('periode_id', $periode->id)->count() : 0;
        $krsMenunggu = $periode ? Krs::where('periode_id', $periode->id)->where('status', 'diajukan')->count() : 0;

        $totalRuang = Ruang::where('is_aktif', true)->count();
        $ruangTerpakai = $periode ? KelasJadwal::whereHas('kelasKuliah', fn ($q) => $q->where('periode_id', $periode->id))
            ->distinct('ruang_id')->whereNotNull('ruang_id')->count('ruang_id') : 0;

        $rerataBebanDosen = $periode ? KelasDosen::whereHas('kelasKuliah', fn ($q) => $q->where('periode_id', $periode->id))
            ->avg('sks_diampu') : null;

        $suratMenunggu = DokumenPengajuan::where('status', 'diajukan')->count();

        $totalNilaiAktif = $periode ? KrsDetail::where('status', 'aktif')
            ->whereHas('krs', fn ($q) => $q->where('periode_id', $periode->id))->count() : 0;
        $nilaiTerisi = $periode ? KrsDetail::where('status', 'aktif')
            ->where(fn ($q) => $q->whereNotNull('nilai_huruf')->orWhereNotNull('nilai_status'))
            ->whereHas('krs', fn ($q) => $q->where('periode_id', $periode->id))->count() : 0;

        $taMenunggu = TugasAkhir::where('status', 'diajukan')->count();
        $yudisiumMenunggu = Yudisium::where('status', 'diusulkan')->count();

        $mahasiswaMengisiKrs = $periode ? Krs::where('periode_id', $periode->id)->whereNot('status', 'draft')
            ->distinct('mahasiswa_id')->count('mahasiswa_id') : 0;

        return [
            'periode' => $periode,
            'kpis' => [
                ['label' => 'Mahasiswa Aktif', 'ikon' => 'orang-grup', 'bg' => '#EAF0F7', 'fg' => '#1A4F8A',
                    'value' => number_format($mahasiswaAktif, 0, ',', '.'),
                    'pct' => $totalMahasiswa ? round($mahasiswaAktif / $totalMahasiswa * 100) : 0,
                    'barColor' => '#1A4F8A', 'subColor' => '#2B8759', 'sub' => "Seluruh {$totalProdi} program studi"],
                ['label' => 'Dosen Aktif', 'ikon' => 'orang-plus', 'bg' => '#EAF0F7', 'fg' => '#1A4F8A',
                    'value' => number_format($dosenAktif, 0, ',', '.'),
                    'pct' => $totalDosen ? round($dosenAktif / $totalDosen * 100) : 0,
                    'barColor' => '#1A4F8A', 'subColor' => '#5B6B7E', 'sub' => "{$totalProdi} program studi"],
                ['label' => 'Kelas Dibuka', 'ikon' => 'kalender', 'bg' => '#FEF1E6', 'fg' => '#DD650F',
                    'value' => number_format($totalKelas, 0, ',', '.'),
                    'pct' => $totalKelas ? round($kelasTerisi / $totalKelas * 100) : 0,
                    'barColor' => '#F47920', 'subColor' => '#5B6B7E',
                    'sub' => $periode ? ucfirst($periode->semester).' '.$periode->tahun_ajaran : 'Belum ada periode aktif'],
                ['label' => 'KRS Menunggu', 'ikon' => 'centang', 'bg' => '#E6F3EC', 'fg' => '#2B8759',
                    'value' => number_format($krsMenunggu, 0, ',', '.'),
                    'pct' => $totalKrs ? round(($totalKrs - $krsMenunggu) / $totalKrs * 100) : 100,
                    'barColor' => $krsMenunggu ? '#F47920' : '#2B8759', 'subColor' => $krsMenunggu ? '#DD650F' : '#2B8759',
                    'sub' => $krsMenunggu ? "{$krsMenunggu} KRS perlu persetujuan PA" : 'Seluruh KRS telah disetujui'],
            ],
            'kpis2' => [
                ['label' => 'Kapasitas Ruang Terpakai', 'value' => $totalRuang ? round($ruangTerpakai / $totalRuang * 100) : 0,
                    'sufiks' => '%', 'sub' => "dari {$totalRuang} ruang aktif", 'subColor' => '#5B6B7E'],
                ['label' => 'Rerata Beban Dosen', 'value' => $rerataBebanDosen ? number_format($rerataBebanDosen, 1) : '—',
                    'sufiks' => '', 'sub' => 'SKS / dosen', 'subColor' => '#5B6B7E'],
                ['label' => 'Permohonan Surat', 'value' => number_format($suratMenunggu, 0, ',', '.'),
                    'sufiks' => '', 'sub' => 'menunggu diproses', 'subColor' => $suratMenunggu ? '#DD650F' : '#2B8759'],
                ['label' => 'Kepatuhan Input Nilai', 'value' => $totalNilaiAktif ? round($nilaiTerisi / $totalNilaiAktif * 100) : 0,
                    'sufiks' => '%', 'sub' => 'komponen nilai terisi', 'subColor' => '#2B8759'],
            ],
            'prodiRows' => ProgramStudi::where('is_aktif', true)
                ->withCount(['mahasiswa as mhs' => fn ($q) => $q->where('status', 'aktif')])
                ->withCount(['dosen as dosen' => fn ($q) => $q->where('is_aktif', true)])
                ->withCount(['kelasKuliah as kelas' => fn ($q) => $periode ? $q->where('periode_id', $periode->id) : $q->whereRaw('1=0')])
                ->orderByDesc('mhs')
                ->limit(8)
                ->get(),
            'roomUsage' => Gedung::withCount('ruang')->get()->map(function ($g) use ($periode) {
                $dipakai = $periode ? KelasJadwal::whereHas('ruang', fn ($q) => $q->where('gedung_id', $g->id))
                    ->whereHas('kelasKuliah', fn ($q) => $q->where('periode_id', $periode->id))
                    ->distinct('ruang_id')->count('ruang_id') : 0;
                $pct = $g->ruang_count ? round($dipakai / $g->ruang_count * 100) : 0;

                return (object) [
                    'nama' => $g->nama, 'pct' => $pct,
                    'warna' => $pct >= 85 ? '#F47920' : ($pct <= 25 ? '#8594A6' : '#1A4F8A'),
                ];
            }),
            'antrean' => [
                ['ikon' => 'centang', 'bg' => $krsMenunggu ? '#FEF1E6' : '#E6F3EC', 'fg' => $krsMenunggu ? '#DD650F' : '#2B8759',
                    'judul' => 'KRS menunggu persetujuan PA',
                    'sub' => $krsMenunggu ? "{$krsMenunggu} KRS perlu ditinjau dosen wali" : 'Seluruh KRS telah disetujui',
                    'tag' => $krsMenunggu ? 'Segera' : 'Selesai', 'tagKelas' => $krsMenunggu ? 'pill-warn' : 'pill-ok'],
                ['ikon' => 'berkas', 'bg' => $suratMenunggu ? '#FEF1E6' : '#E6F3EC', 'fg' => $suratMenunggu ? '#DD650F' : '#2B8759',
                    'judul' => 'Permohonan surat menunggu',
                    'sub' => $suratMenunggu ? "{$suratMenunggu} permohonan perlu diproses" : 'Tidak ada permohonan tertunda',
                    'tag' => $suratMenunggu ? 'Segera' : 'Selesai', 'tagKelas' => $suratMenunggu ? 'pill-warn' : 'pill-ok'],
                ['ikon' => 'topi', 'bg' => $taMenunggu ? '#EAF0F7' : '#E6F3EC', 'fg' => $taMenunggu ? '#1A4F8A' : '#2B8759',
                    'judul' => 'Pengajuan judul tugas akhir',
                    'sub' => $taMenunggu ? "{$taMenunggu} judul menunggu persetujuan" : 'Tidak ada judul tertunda',
                    'tag' => $taMenunggu ? 'Baru' : 'Selesai', 'tagKelas' => $taMenunggu ? 'pill-info' : 'pill-ok'],
                ['ikon' => 'pensil', 'bg' => $yudisiumMenunggu ? '#F2EFE7' : '#E6F3EC', 'fg' => $yudisiumMenunggu ? '#5B6B7E' : '#2B8759',
                    'judul' => 'Yudisium menunggu penetapan SK',
                    'sub' => $yudisiumMenunggu ? "{$yudisiumMenunggu} mahasiswa menunggu SK" : 'Tidak ada yudisium tertunda',
                    'tag' => $yudisiumMenunggu ? 'Ditinjau' : 'Selesai', 'tagKelas' => $yudisiumMenunggu ? 'pill-muted' : 'pill-ok'],
            ],
            'progres' => [
                'pct' => $mahasiswaAktif ? round($mahasiswaMengisiKrs / $mahasiswaAktif * 100) : 0,
                'sub' => "{$mahasiswaMengisiKrs} dari {$mahasiswaAktif} mahasiswa telah mengisi KRS.",
                'kelasDibuka' => $totalKelas,
                'krsTertunda' => $krsMenunggu,
            ],
            'aktivitas' => AuditLog::with('user')->latest()->limit(4)->get()->map(function ($log) {
                $verba = ['create' => 'menambahkan', 'update' => 'memperbarui', 'delete' => 'menghapus'];
                $warna = ['create' => '#2B8759', 'update' => '#1A4F8A', 'delete' => '#C0392B'];

                return (object) [
                    'teks' => ($log->user?->name ?? 'Sistem').' '.($verba[$log->aksi] ?? $log->aksi)." data {$log->tabel}",
                    'waktu' => $log->created_at->locale('id')->diffForHumans(),
                    'warna' => $warna[$log->aksi] ?? '#8594A6',
                ];
            }),
            'kalender' => $periode ? KalenderAkademik::where('periode_id', $periode->id)
                ->where('mulai', '>=', now())
                ->orderBy('mulai')
                ->limit(3)
                ->get()
                ->map(fn ($k) => (object) [
                    'bulan' => mb_strtoupper($k->mulai->translatedFormat('M')),
                    'tanggal' => $k->mulai->format('d'),
                    'judul' => self::labelKegiatan($k->kegiatan).($k->keterangan ? " — {$k->keterangan}" : ''),
                ]) : collect(),
        ];
    }

    private static function labelKegiatan(string $kegiatan): string
    {
        return [
            'herregistrasi' => 'Herregistrasi', 'krs' => 'Pengisian KRS', 'perubahan_krs' => 'Perubahan KRS',
            'perkuliahan' => 'Perkuliahan', 'uts' => 'UTS', 'uas' => 'UAS', 'input_nilai' => 'Batas Input Nilai',
            'yudisium' => 'Yudisium', 'wisuda' => 'Wisuda', 'libur' => 'Libur', 'lainnya' => 'Agenda',
        ][$kegiatan] ?? ucfirst($kegiatan);
    }

    private function eksekutif(Request $request)
    {
        $user = $request->user();
        $ids = $user->cakupanProdiIds(); // null = semua
        $periode = Periode::aktifSaatIni();
        // Kaprodi punya program_studi_id sendiri; dekan/pimpinan tidak — walau
        // cakupan mereka kebetulan cuma 1 prodi, tampilannya tetap per-prodi.
        $prodiTunggal = $user->program_studi_id !== null;

        $mhs = fn () => Mahasiswa::query()->when($ids !== null, fn ($q) => $q->whereIn('program_studi_id', $ids));
        $mhsAktifIds = $mhs()->where('status', 'aktif')->pluck('id');

        $perProdi = ProgramStudi::query()
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->withCount([
                'mahasiswa as aktif' => fn ($q) => $q->where('status', 'aktif'),
                'mahasiswa as lulus' => fn ($q) => $q->where('status', 'lulus'),
                'mahasiswa as total',
            ])
            ->orderByDesc('aktif')
            ->get();

        $angkatan = $mhs()->selectRaw('angkatan,
                count(*) filter (where status = ?) as aktif,
                count(*) filter (where status = ?) as cuti,
                count(*) filter (where status = ?) as lulus,
                count(*) as total', ['aktif', 'cuti', 'lulus'])
            ->groupBy('angkatan')->orderByDesc('angkatan')->limit(6)->get();

        $latestIpkSub = fn ($ids2) => MahasiswaSemester::whereIn('mahasiswa_id', $ids2)
            ->whereIn('id', function ($q) use ($ids2) {
                $q->selectRaw('MAX(id)')->from('mahasiswa_semester')->whereIn('mahasiswa_id', $ids2)->groupBy('mahasiswa_id');
            });

        $ipkRata = (clone $latestIpkSub($mhsAktifIds))->avg('ipk');
        $periodeSebelumnya = $periode ? Periode::where('kode', '<', $periode->kode)->orderByDesc('kode')->first() : null;
        $ipkRataSebelumnya = $periodeSebelumnya
            ? MahasiswaSemester::where('periode_id', $periodeSebelumnya->id)->whereIn('mahasiswa_id', $mhs()->pluck('id'))->avg('ipk')
            : null;
        $ipkDelta = ($ipkRata && $ipkRataSebelumnya) ? round($ipkRata - $ipkRataSebelumnya, 2) : null;

        $ipkBuckets = ['< 2.5' => 0, '2.5–3.0' => 0, '3.0–3.5' => 0, '3.5–4.0' => 0];
        foreach ((clone $latestIpkSub($mhsAktifIds))->pluck('ipk') as $ipk) {
            $ipk = (float) $ipk;
            $key = $ipk < 2.5 ? '< 2.5' : ($ipk < 3.0 ? '2.5–3.0' : ($ipk < 3.5 ? '3.0–3.5' : '3.5–4.0'));
            $ipkBuckets[$key]++;
        }
        $ipkMax = max($ipkBuckets) ?: 1;
        $ipkWarna = ['< 2.5' => '#C0392B', '2.5–3.0' => '#F47920', '3.0–3.5' => '#1A4F8A', '3.5–4.0' => '#2B8759'];
        $ipkDist = collect($ipkBuckets)->map(fn ($jumlah, $label) => (object) [
            'label' => $label, 'count' => $jumlah,
            'tinggi' => $jumlah > 0 ? max(6, (int) round($jumlah / $ipkMax * 90)) : 4,
            'warna' => $ipkWarna[$label],
        ])->values();

        $perStatus = $mhs()->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');

        $totalDosen = Dosen::where('is_aktif', true)->when($ids !== null, fn ($q) => $q->whereIn('program_studi_id', $ids))->count();

        $bebanDosen = Dosen::where('is_aktif', true)
            ->when($ids !== null, fn ($q) => $q->whereIn('program_studi_id', $ids))
            ->withSum(['kelasDiampu as sks' => fn ($q) => $periode ? $q->whereHas('kelasKuliah', fn ($w) => $w->where('periode_id', $periode->id)) : $q->whereRaw('1=0')], 'sks_diampu')
            ->orderByDesc('sks')
            ->limit(6)->get()
            ->map(function ($d) {
                $sks = (float) ($d->sks ?? 0);
                [$tag, $warna] = $sks > 16 ? ['Berlebih', '#DD650F'] : ($sks < 12 ? ['Kurang', '#1A4F8A'] : ['Normal', '#2B8759']);

                return (object) ['nama' => $d->nama_lengkap, 'sks' => rtrim(rtrim(number_format($sks, 1), '0'), '.'), 'tag' => $tag, 'warna' => $warna];
            });

        $statusTaLabel = ['diajukan' => 'Diajukan', 'bimbingan' => 'Bimbingan', 'sidang' => 'Sidang Terjadwal', 'revisi' => 'Revisi', 'selesai' => 'Selesai'];
        $statusTaWarna = ['diajukan' => '#8594A6', 'bimbingan' => '#1A4F8A', 'sidang' => '#F47920', 'revisi' => '#DD650F', 'selesai' => '#2B8759'];
        $taCounts = TugasAkhir::whereHas('mahasiswa', fn ($q) => $q->when($ids !== null, fn ($w) => $w->whereIn('program_studi_id', $ids)))
            ->whereNot('status', 'dibatalkan')
            ->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');
        $taFunnel = collect($statusTaLabel)->map(fn ($label, $status) => (object) [
            'label' => $label, 'count' => (int) ($taCounts[$status] ?? 0), 'warna' => $statusTaWarna[$status],
        ])->values();

        $risikoIpk = (clone $latestIpkSub($mhsAktifIds))->where('ipk', '<', 2.5)->with('mahasiswa')->orderBy('ipk')->limit(5)->get()
            ->map(fn ($s) => (object) [
                'nama' => $s->mahasiswa->nama, 'reason' => 'IPK '.number_format($s->ipk, 2).' · di bawah 2.5',
                'tag' => $s->ipk < 2.0 ? 'Kritis' : 'Waspada', 'warna' => $s->ipk < 2.0 ? '#C0392B' : '#DD650F',
            ]);
        $risikoKrs = $periode ? $mhs()->where('status', 'aktif')
            ->whereDoesntHave('krs', fn ($q) => $q->where('periode_id', $periode->id)->whereNot('status', 'draft'))
            ->limit(5)->get()
            ->map(fn ($m) => (object) ['nama' => $m->nama, 'reason' => 'Belum mengisi KRS periode berjalan', 'tag' => 'Waspada', 'warna' => '#DD650F']) : collect();
        $risks = $risikoIpk->concat($risikoKrs)->take(3)->values();

        $intake = $mhs()->selectRaw('angkatan, count(*) as jumlah')->groupBy('angkatan')->orderBy('angkatan')->get()->slice(-6)->values();
        $intakeMax = $intake->max('jumlah') ?: 1;
        $intakeTrend = $intake->map(fn ($a, $i) => (object) [
            'label' => (string) $a->angkatan, 'count' => $a->jumlah,
            'tinggi' => max(6, (int) round($a->jumlah / $intakeMax * 100)),
            'warna' => $i === $intake->count() - 1 ? '#F47920' : '#C7D2E3',
        ]);
        $intakeDelta = $intake->count() > 1 && $intake[$intake->count() - 2]->jumlah > 0
            ? round(($intake->last()->jumlah - $intake[$intake->count() - 2]->jumlah) / $intake[$intake->count() - 2]->jumlah * 100)
            : null;

        $yudisiumScoped = Yudisium::where('status', 'ditetapkan')
            ->whereHas('mahasiswa', fn ($q) => $q->when($ids !== null, fn ($w) => $w->whereIn('program_studi_id', $ids)))
            ->with('mahasiswa.programStudi')->get();
        $durasiTahun = ['S1' => 4, 'D4' => 4, 'D3' => 3, 'S2' => 2, 'S3' => 3, 'Profesi' => 1, 'Sp-1' => 2];
        $masaStudi = $yudisiumScoped->filter(fn ($y) => $y->tanggal_yudisium && $y->mahasiswa)
            ->map(fn ($y) => $y->mahasiswa->tanggal_masuk->diffInDays($y->tanggal_yudisium) / 365.25);
        $rerataMasaStudi = $masaStudi->isNotEmpty() ? round($masaStudi->avg(), 1) : null;
        $tepatWaktu = $yudisiumScoped->filter(function ($y) use ($durasiTahun) {
            if (! $y->tanggal_yudisium || ! $y->mahasiswa) {
                return false;
            }
            $batas = $durasiTahun[$y->mahasiswa->programStudi->jenjang] ?? 4;

            return $y->mahasiswa->tanggal_masuk->diffInDays($y->tanggal_yudisium) / 365.25 <= $batas;
        })->count();
        $lulusTepatWaktuPct = $yudisiumScoped->isNotEmpty() ? round($tepatWaktu / $yudisiumScoped->count() * 100) : null;

        $akreditasi = null;
        if ($prodiTunggal) {
            $prodi = ProgramStudi::find($ids[0]);
            $akreditasi = ['value' => $prodi->akreditasi ?? '—', 'sub' => 'BAN-PT'.($prodi->akreditasi_berlaku_sampai ? ' · s.d. '.$prodi->akreditasi_berlaku_sampai->format('Y') : '')];
        } else {
            $prodiSet = ProgramStudi::when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->get();
            $unggul = $prodiSet->where('akreditasi', 'Unggul')->count();
            $akreditasi = ['value' => "{$unggul}/{$prodiSet->count()}", 'sub' => 'Program Unggul'];
        }

        $quickActions = collect([
            ['label' => 'Lihat Kurikulum', 'perm' => 'kurikulum.kelola', 'route' => 'akademik.kurikulum.index', 'bg' => '#EAF0F7', 'fg' => '#1A4F8A', 'path' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>'],
            ['label' => 'Kelola Jadwal', 'perm' => 'kelas.kelola', 'route' => 'akademik.kelas.index', 'bg' => '#FEF1E6', 'fg' => '#DD650F', 'path' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>'],
            ['label' => 'Rekap Beban Dosen', 'perm' => 'kelas.kelola', 'route' => 'akademik.beban-dosen', 'bg' => '#E6F3EC', 'fg' => '#2B8759', 'path' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>'],
            ['label' => 'Pantau Tugas Akhir', 'perm' => 'ta.kelola', 'route' => 'akademik.ta.index', 'bg' => '#F2EFE7', 'fg' => '#5B6B7E', 'path' => '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>'],
        ])->filter(fn ($a) => $user->can($a['perm']))->values();

        $keuangan = null;
        if ($user->can('keuangan.lihat') && $periode) {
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

        $totalAktif = $mhsAktifIds->count();

        return view('pimpinan.dashboard', [
            'periode' => $periode,
            'cakupan' => $user->fakultas?->nama ?? ($user->programStudi?->nama ?? 'Seluruh Universitas'),
            'prodiTunggal' => $prodiTunggal,
            'totalAktif' => $totalAktif,
            'totalLulus' => $mhs()->where('status', 'lulus')->count(),
            'totalDosen' => $totalDosen,
            'rasioDosen' => $totalDosen ? round($totalAktif / $totalDosen) : null,
            'totalProdi' => $perProdi->count(),
            'ipkRata' => $ipkRata,
            'ipkDelta' => $ipkDelta,
            'perProdi' => $perProdi,
            'angkatan' => $angkatan,
            'perStatus' => $perStatus,
            'totalMahasiswa' => $mhs()->count(),
            'ipkDist' => $ipkDist,
            'bebanDosen' => $bebanDosen,
            'taFunnel' => $taFunnel,
            'risks' => $risks,
            'intakeTrend' => $intakeTrend,
            'intakeDelta' => $intakeDelta,
            'rerataMasaStudi' => $rerataMasaStudi,
            'lulusTepatWaktuPct' => $lulusTepatWaktuPct,
            'akreditasi' => $akreditasi,
            'quickActions' => $quickActions,
            'keuangan' => $keuangan,
        ]);
    }
}

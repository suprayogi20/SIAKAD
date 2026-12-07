@extends('layouts.base')

@php
    $user = auth()->user();
    $notifTerbaru = $user->notifications()->latest()->take(8)->get();
    $notifBelumBaca = $user->unreadNotifications()->count();

    $ikon = [
        'home' => '<path d="M3 12l9-9 9 9M5 10v10a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V10"/>',
        'kalender' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'berkas' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>',
        'topi' => '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'orang' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>',
        'orang-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 11h-6M19 8v6"/>',
        'orang-grup' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'buku' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'gedung' => '<path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-3"/>',
        'centang' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'kartu' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20M6 15h4"/>',
        'pensil' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'setel' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'unggah' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'megafon' => '<path d="M3 11v3a1 1 0 0 0 1 1h1l4 4v-13l-4 4H4a1 1 0 0 0-1 1z"/><path d="M15 8a4 4 0 0 1 0 7M18 5a8 8 0 0 1 0 13"/>',
    ];

    // Menu dibangun dari permission — [label, ikon, route name|null, pola aktif|null]
    $menu = [['Beranda', [['Dashboard', 'home', 'dashboard', 'dashboard']]]];

    // Menu personal mahasiswa — hanya untuk akun yang tertaut ke data mahasiswa
    if ($user->can('krs.isi') && $user->mahasiswa) {
        $edomService = app(\App\Services\EdomService::class);
        $edomBelum = \App\Models\Krs::where('mahasiswa_id', $user->mahasiswa->id)->with('periode')->get()
            ->pluck('periode')->unique('id')
            ->sum(fn ($periode) => $edomService->kelasBelumDievaluasi($user->mahasiswa, $periode)->count());

        $menuAkademikMhs = [
            ['KRS', 'berkas', 'krs.index', 'krs.*'],
            ['Jadwal Kuliah', 'kalender', 'jadwal.index', 'jadwal.*'],
            ['Nilai & Transkrip', 'topi', 'khs.index', 'khs.*'],
            ['Absensi & Kartu Ujian', 'centang', 'absensi.index', 'absensi.*'],
            ['Tugas Akhir', 'topi', 'tugas-akhir.index', 'tugas-akhir.*'],
            ['MBKM', 'unggah', 'mbkm.index', 'mbkm.*'],
            ['Permohonan Surat', 'berkas', 'surat.index', 'surat.*'],
            ['Pembayaran SPP', 'kartu', 'tagihan-saya.index', 'tagihan-saya.*'],
            ['Evaluasi Dosen', 'pensil', 'edom.index', 'edom.*', $edomBelum],
        ];

        if ($user->mahasiswa->status === 'lulus') {
            $tracerBelum = app(\App\Services\TracerStudyService::class)->tahunBelumDiisi($user->mahasiswa)->count();
            $menuAkademikMhs[] = ['Tracer Study', 'topi', 'tracer-study.index', 'tracer-study.*', $tracerBelum];
        }

        $menu[] = ['Akademik', $menuAkademikMhs];
    }

    // Menu personal dosen — hanya untuk akun yang tertaut ke data dosen
    $pengajaran = [];
    if ($user->can('nilai.input') && $user->dosen) {
        $periodeAktif = \App\Models\Periode::aktifSaatIni();
        $kelasBelumNilai = $periodeAktif ? \App\Models\KelasKuliah::whereHas('dosen', fn ($q) => $q->where('dosen_id', $user->dosen->id))
            ->where('periode_id', $periodeAktif->id)
            ->withCount([
                'peserta as jumlah_dinilai' => fn ($q) => $q->where('status', 'aktif')
                    ->where(fn ($w) => $w->whereNotNull('nilai_huruf')->orWhereNotNull('nilai_status')),
                'peserta as jumlah_aktif' => fn ($q) => $q->where('status', 'aktif'),
            ])->get()->filter(fn ($k) => $k->jumlah_aktif > 0 && $k->jumlah_dinilai < $k->jumlah_aktif)->count() : 0;

        $pengajaran[] = ['Jadwal Mengajar', 'kalender', 'jadwal-mengajar.index', 'jadwal-mengajar.*'];
        $pengajaran[] = ['Kelas Saya & Input Nilai', 'pensil', 'nilai.index', 'nilai.*', $kelasBelumNilai];
    }
    if ($user->can('krs.setujui') && $user->dosen) {
        $pengajaran[] = ['Perwalian', 'orang', 'perwalian.index', 'perwalian.*'];
        $mbkmMenunggu = \App\Models\MbkmKegiatan::whereHas('mahasiswa', fn ($q) => $q->where('dosen_pa_id', $user->dosen->id))
            ->where('status', 'diajukan')->count();
        $pengajaran[] = ['Persetujuan MBKM', 'unggah', 'mbkm-persetujuan.index', 'mbkm-persetujuan.*', $mbkmMenunggu];
    }
    if ($user->can('nilai.input') && $user->dosen) {
        $pengajaran[] = ['Bimbingan TA', 'topi', 'bimbingan.index', 'bimbingan.*'];
        $pengajaran[] = ['Hasil EDOM', 'centang', 'edom-hasil.index', 'edom-hasil.*'];
    }
    if ($pengajaran) $menu[] = ['Perkuliahan', $pengajaran];

    if ($user->can('master.kelola')) {
        $masterData = [
            ['Fakultas & Prodi', 'gedung', 'master.program-studi.index', 'master.program-studi.*|master.fakultas.*'],
            ['Periode & Kalender', 'kalender', 'master.periode.index', 'master.periode.*|master.kalender-akademik.*'],
            ['Gedung & Ruang', 'gedung', 'master.ruang.index', 'master.ruang.*|master.gedung.*'],
            ['Data Dosen', 'orang-plus', 'master.dosen.index', 'master.dosen.*'],
        ];
        if ($user->can('edom.kelola')) {
            $masterData[] = ['Pertanyaan EDOM', 'pensil', 'master.edom-pertanyaan.index', 'master.edom-pertanyaan.*'];
        }
        if ($user->can('pengumuman.kelola')) {
            $masterData[] = ['Pengumuman', 'megafon', 'master.pengumuman.index', 'master.pengumuman.*'];
        }
        $menu[] = ['Master Data', $masterData];
    }

    $akademikAdmin = [];
    if ($user->can('kurikulum.kelola')) {
        $akademikAdmin[] = ['Kurikulum', 'buku', 'akademik.kurikulum.index', 'akademik.kurikulum.*'];
        $akademikAdmin[] = ['Mata Kuliah', 'berkas', 'akademik.mata-kuliah.index', 'akademik.mata-kuliah.*|akademik.mata-kuliah.obe'];
        $akademikAdmin[] = ['CPL', 'centang', 'akademik.cpl.index', 'akademik.cpl.*'];
        $akademikAdmin[] = ['Ketercapaian CPL', 'topi', 'akademik.capaian.index', 'akademik.capaian.*'];
    }
    if ($user->can('mahasiswa.kelola')) {
        $akademikAdmin[] = ['Data Mahasiswa', 'orang-grup', 'akademik.mahasiswa.index', 'akademik.mahasiswa.index'];
    }
    if ($user->can('mahasiswa.impor')) {
        $akademikAdmin[] = ['Impor Mahasiswa', 'unggah', 'akademik.mahasiswa.impor', 'akademik.mahasiswa.impor*'];
    }
    if ($user->can('mahasiswa.kelola')) {
        $suratMenunggu = \App\Models\DokumenPengajuan::where('status', 'diajukan')->count();
        $akademikAdmin[] = ['Permohonan Surat', 'berkas', 'akademik.dokumen.index', 'akademik.dokumen.*', $suratMenunggu];
        $mbkmSiapKonversi = \App\Models\MbkmKegiatan::where('status', 'disetujui')->count();
        $akademikAdmin[] = ['Konversi MBKM', 'unggah', 'akademik.mbkm.index', 'akademik.mbkm.*', $mbkmSiapKonversi];
    }
    if ($user->can('kelas.kelola')) {
        $akademikAdmin[] = ['Kelas & Jadwal', 'kalender', 'akademik.kelas.index', 'akademik.kelas.*'];
        $akademikAdmin[] = ['Beban Dosen', 'centang', 'akademik.beban-dosen', 'akademik.beban-dosen'];
    }
    if ($user->can('ta.kelola')) {
        $akademikAdmin[] = ['Tugas Akhir', 'topi', 'akademik.ta.index', 'akademik.ta.*'];
    }
    if ($user->can('yudisium.kelola')) {
        $akademikAdmin[] = ['Yudisium & Wisuda', 'topi', 'akademik.yudisium.index', 'akademik.yudisium.*'];
    }
    if ($user->can('laporan.akademik')) {
        $akademikAdmin[] = ['Dashboard Akreditasi', 'topi', 'akademik.akreditasi.index', 'akademik.akreditasi.*'];
        $akademikAdmin[] = ['Tracer Study Alumni', 'orang-grup', 'akademik.tracer-study.index', 'akademik.tracer-study.*'];
    }
    if ($akademikAdmin) $menu[] = ['Akademik', $akademikAdmin];

    if ($user->can('keuangan.kelola')) {
        $menu[] = ['Keuangan', [
            ['Tarif & Jenis Biaya', 'kartu', 'keuangan.tarif.index', 'keuangan.tarif.*'],
            ['Tagihan Mahasiswa', 'berkas', 'keuangan.tagihan.index', 'keuangan.tagihan.*'],
        ]];
    }

    if ($user->can('feeder.sinkron')) {
        $menu[] = ['PDDIKTI', [
            ['Sinkronisasi Feeder', 'unggah', 'feeder.index', 'feeder.*'],
        ]];
    }

    $sistem = [];
    if ($user->can('user.kelola')) {
        $sistem[] = ['Pengguna', 'orang', 'pengguna.index', 'pengguna.*'];
        $sistem[] = ['Pengaturan', 'setel', null, null];
    }
    if ($user->can('audit.lihat')) {
        $sistem[] = ['Log Audit', 'berkas', 'audit.index', 'audit.*'];
    }
    if ($sistem) $menu[] = ['Sistem', $sistem];

    $roleLabels = [
        'admin' => 'Administrator', 'baak' => 'Admin BAAK', 'kaprodi' => 'Kaprodi',
        'dosen' => 'Dosen', 'dosen_pa' => 'Dosen PA', 'mahasiswa' => 'Mahasiswa',
        'keuangan' => 'Keuangan', 'operator_pddikti' => 'Operator PDDIKTI', 'pimpinan' => 'Pimpinan',
    ];
    $peranUtama = $roleLabels[$user->getRoleNames()->first()] ?? 'Pengguna';
@endphp

@section('body')
<div style="min-height: 100vh; display: grid; grid-template-columns: 248px 1fr; animation: v4fade .5s ease;">
    {{-- SIDEBAR --}}
    <aside style="background: #fff; border-right: 1px solid #E4E2DB; padding: 0 16px 20px; display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh;">
        <a href="{{ route('dashboard') }}" style="display: flex; align-items: center; gap: 11px; padding: 15px 8px; border-bottom: 1px solid #EEECE4; margin-bottom: 12px;">
            <span style="width: 36px; height: 36px; border-radius: 8px; background: #1A4F8A; color: #fff; display: grid; place-items: center; font-weight: 800; font-size: 14px; position: relative; overflow: hidden;">T<span style="position: absolute; inset: 0; background: linear-gradient(135deg, transparent 45%, rgba(244,121,32,.55) 46%, rgba(244,121,32,.55) 54%, transparent 55%);"></span></span>
            <span style="line-height: 1.1;"><span style="display: block; font-weight: 700; font-size: 14px; color: #0E1F33;">SIAKAD</span><span style="display: block; font-size: 11px; color: #5B6B7E;">{{ $peranUtama }}</span></span>
        </a>
        <nav id="sidebar-nav" style="flex: 1; overflow-y: auto;">
            @foreach ($menu as [$judul, $items])
                <div class="nav-label">{{ $judul }}</div>
                @foreach ($items as $item)
                    @php
                        [$label, $namaIkon, $rute, $polaAktif] = $item;
                        $badge = $item[4] ?? null;
                        $aktif = $polaAktif && collect(explode('|', $polaAktif))->contains(fn ($p) => request()->routeIs($p));
                    @endphp
                    <a href="{{ $rute ? route($rute) : '#' }}" class="nav-item {{ $aktif ? 'active' : '' }}" @if(!$rute) title="Segera hadir" style="opacity:.55;" @endif>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" style="width:17px;height:17px;flex:none;">{!! $ikon[$namaIkon] !!}</svg>
                        <span style="flex:1;">{{ $label }}</span>
                        @if ($badge)
                            <span style="background: #F47920; color: #fff; font-size: 10.5px; font-weight: 700; line-height: 1; padding: 3px 6px; border-radius: 999px;">{{ $badge }}</span>
                        @endif
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div style="margin-top: auto; padding-top: 14px; position: relative;">
            {{-- fade halus di atas kartu akun, penanda area nav bisa di-scroll --}}
            <div style="position: absolute; top: -14px; left: 0; right: 0; height: 14px; background: linear-gradient(to bottom, transparent, #fff); pointer-events: none;"></div>
            <div class="akun-kartu">
                <div style="display: flex; align-items: center; gap: 10px; padding: 4px; margin-bottom: 10px;">
                    <span class="akun-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                    <div style="flex: 1; min-width: 0;">
                        <div style="font-size: 13px; font-weight: 600; color: #0E1F33; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $user->name }}</div>
                        <div style="font-size: 11px; color: #8594A6; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $user->username ?? $user->email }}</div>
                    </div>
                </div>
                <form method="post" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-keluar">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- MAIN --}}
    <div style="min-width: 0; display: flex; flex-direction: column;">
        <div id="topbar" style="display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 15px 32px; border-bottom: 1px solid #E4E2DB; background: #fff; position: sticky; top: 0; z-index: 20;">
            <div style="display: flex; align-items: center; gap: 8px; font-size: 13px; color: #5B6B7E;">
                <span>{{ $peranUtama }}</span><span style="opacity: .4;">/</span><span>@yield('crumb-mid', 'Portal')</span><span style="opacity: .4;">/</span><span style="color: #0E1F33; font-weight: 500;">@yield('crumb-now', 'Dashboard')</span>
            </div>
            <div style="position: relative;">
                <button id="notif-bell" onclick="document.getElementById('notif-dropdown').classList.toggle('terbuka'); event.stopPropagation();"
                        style="width: 36px; height: 36px; border-radius: 8px; display: grid; place-items: center; background: #fff; border: 1px solid #E4E2DB; color: #5B6B7E; cursor: pointer; position: relative;" title="Notifikasi">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    @if($notifBelumBaca > 0)
                        <span style="position: absolute; top: 3px; right: 3px; min-width: 15px; height: 15px; padding: 0 3px; border-radius: 999px; background: #F47920; border: 2px solid #fff; color: #fff; font-size: 9px; font-weight: 700; display: grid; place-items: center; line-height: 1;">{{ $notifBelumBaca > 9 ? '9+' : $notifBelumBaca }}</span>
                    @endif
                </button>
                <div id="notif-dropdown" style="display: none; position: absolute; right: 0; top: 44px; width: 340px; background: #fff; border: 1px solid #E4E2DB; border-radius: 12px; box-shadow: 0 20px 50px -20px rgba(11,42,77,.35); z-index: 30; overflow: hidden;">
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 12px 16px; border-bottom: 1px solid #EEECE4;">
                        <span style="font-size: 13px; font-weight: 600;">Notifikasi</span>
                        @if($notifBelumBaca > 0)
                            <form method="post" action="{{ route('notifikasi.baca-semua') }}">
                                @csrf
                                <button type="submit" style="border: none; background: none; color: #1A4F8A; font-size: 11.5px; font-weight: 600; cursor: pointer; padding: 0;">Tandai semua dibaca</button>
                            </form>
                        @endif
                    </div>
                    <div style="max-height: 360px; overflow-y: auto;">
                        @forelse ($notifTerbaru as $n)
                            <a href="{{ route('notifikasi.baca', $n->id) }}" style="display: block; padding: 11px 16px; border-bottom: 1px solid #F5F3EC; text-decoration: none; color: inherit; background: {{ $n->read_at ? '#fff' : '#F2F7FC' }};">
                                <div style="font-size: 12.5px; font-weight: 600; margin-bottom: 2px;">{{ $n->data['judul'] ?? 'Notifikasi' }}</div>
                                <div style="font-size: 11.5px; color: #5B6B7E; line-height: 1.4; margin-bottom: 3px;">{{ $n->data['pesan'] ?? '' }}</div>
                                <div style="font-size: 10.5px; color: #8594A6;">{{ $n->created_at->diffForHumans() }}</div>
                            </a>
                        @empty
                            <div style="padding: 30px 16px; text-align: center; color: #8594A6; font-size: 12.5px;">Belum ada notifikasi.</div>
                        @endforelse
                    </div>
                    <a href="{{ route('notifikasi.index') }}" style="display: block; text-align: center; padding: 10px; font-size: 12px; font-weight: 600; color: #1A4F8A; text-decoration: none; border-top: 1px solid #EEECE4;">Lihat semua notifikasi</a>
                </div>
            </div>
        </div>

        <div style="padding: 28px 32px 56px;">
            @include('partials.flash')
            @yield('content')
        </div>
    </div>
</div>

<x-modal-hapus />
@endsection

@push('scripts')
<script>
// Jaga posisi scroll sidebar antar halaman: kembalikan posisi tersimpan,
// atau gulir ke menu aktif bila belum ada posisi tersimpan.
(function () {
    const nav = document.getElementById('sidebar-nav');
    if (!nav) return;

    const tersimpan = sessionStorage.getItem('sidebar-scroll');
    if (tersimpan !== null) {
        nav.scrollTop = parseInt(tersimpan, 10);
    } else {
        nav.querySelector('.nav-item.active')?.scrollIntoView({ block: 'center' });
    }

    // Simpan posisi saat pengguna mengeklik menu / meninggalkan halaman
    window.addEventListener('pagehide', function () {
        sessionStorage.setItem('sidebar-scroll', String(nav.scrollTop));
    });
})();
</script>
@endpush

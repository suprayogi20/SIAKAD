@extends('layouts.base')

@php
    $user = auth()->user();

    // Menu sidebar dibangun dari permission (bukan hard-code peran),
    // sehingga peran gabungan (mis. dosen + dosen_pa) otomatis benar.
    $menuSections = [];

    $akademik = [];
    if ($user->can('krs.isi')) {
        $akademik[] = ['label' => 'KRS', 'href' => '#'];
        $akademik[] = ['label' => 'Jadwal Kuliah', 'href' => '#'];
        $akademik[] = ['label' => 'Kartu Hasil Studi', 'href' => '#'];
        $akademik[] = ['label' => 'Transkrip', 'href' => '#'];
    }
    if ($akademik) {
        $menuSections[] = ['title' => 'AKADEMIK', 'items' => $akademik];
    }

    $pengajaran = [];
    if ($user->can('nilai.input')) {
        $pengajaran[] = ['label' => 'Kelas Saya', 'href' => '#'];
        $pengajaran[] = ['label' => 'Input Nilai', 'href' => '#'];
    }
    if ($user->can('krs.setujui')) {
        $pengajaran[] = ['label' => 'Perwalian', 'href' => '#'];
    }
    if ($pengajaran) {
        $menuSections[] = ['title' => 'PENGAJARAN', 'items' => $pengajaran];
    }

    $pengelolaan = [];
    if ($user->can('master.kelola')) {
        $pengelolaan[] = ['label' => 'Master Data', 'href' => '#'];
    }
    if ($user->can('kurikulum.kelola')) {
        $pengelolaan[] = ['label' => 'Kurikulum', 'href' => '#'];
    }
    if ($user->can('mahasiswa.kelola')) {
        $pengelolaan[] = ['label' => 'Mahasiswa', 'href' => '#'];
    }
    if ($user->can('kelas.kelola')) {
        $pengelolaan[] = ['label' => 'Kelas & Jadwal', 'href' => '#'];
    }
    if ($user->can('krs.kelola')) {
        $pengelolaan[] = ['label' => 'Kelola KRS', 'href' => '#'];
    }
    if ($pengelolaan) {
        $menuSections[] = ['title' => 'PENGELOLAAN', 'items' => $pengelolaan];
    }

    $sistem = [];
    if ($user->can('user.kelola')) {
        $sistem[] = ['label' => 'Pengguna', 'href' => '#'];
    }
    if ($user->can('pengaturan.kelola')) {
        $sistem[] = ['label' => 'Pengaturan', 'href' => '#'];
    }
    if ($user->can('audit.lihat')) {
        $sistem[] = ['label' => 'Log Audit', 'href' => '#'];
    }
    if ($sistem) {
        $menuSections[] = ['title' => 'SISTEM', 'items' => $sistem];
    }

    $roleLabels = [
        'admin' => 'Administrator',
        'baak' => 'BAAK',
        'kaprodi' => 'Ketua Program Studi',
        'dosen' => 'Dosen',
        'dosen_pa' => 'Dosen Pembimbing Akademik',
        'mahasiswa' => 'Mahasiswa',
        'keuangan' => 'Bagian Keuangan',
        'operator_pddikti' => 'Operator PDDIKTI',
        'pimpinan' => 'Pimpinan',
    ];
    $roleLabel = collect($user->getRoleNames())
        ->map(fn ($r) => $roleLabels[$r] ?? ucfirst($r))
        ->implode(' · ') ?: 'Pengguna';
@endphp

@section('body')
<div style="min-height: 100vh; display: grid; grid-template-columns: 264px 1fr; background: #f2ede4; animation: siakadFade .4s ease;">
    {{-- SIDEBAR --}}
    <aside style="background: linear-gradient(180deg, #1e3a8a 0%, #172c66 100%); color: #fff; display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh;">
        <div style="padding: 22px 22px 18px; display: flex; align-items: center; gap: 11px; border-bottom: 1px solid rgba(255,255,255,.12);">
            <div style="background: #fff; border-radius: 10px; padding: 5px; display: grid; place-items: center;">
                <img src="{{ asset('images/logo-tazkia.jpg') }}" alt="Tazkia" style="width: 32px; height: 32px; border-radius: 6px; object-fit: cover;">
            </div>
            <div style="line-height: 1.2;">
                <div style="font-weight: 700; font-size: 14px; letter-spacing: .3px;">SIAKAD</div>
                <div style="font-size: 11.5px; color: rgba(255,255,255,.7);">Universitas Tazkia</div>
            </div>
        </div>
        <nav style="flex: 1; overflow-y: auto; padding: 16px 12px;">
            <div style="margin-bottom: 18px;">
                <div style="font-size: 10.5px; font-weight: 700; letter-spacing: 1px; color: rgba(255,255,255,.45); padding: 0 12px 8px;">UTAMA</div>
                <a href="{{ route('dashboard') }}" class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <span class="dot"></span>
                    Dashboard
                </a>
            </div>
            @foreach ($menuSections as $section)
                <div style="margin-bottom: 18px;">
                    <div style="font-size: 10.5px; font-weight: 700; letter-spacing: 1px; color: rgba(255,255,255,.45); padding: 0 12px 8px;">{{ $section['title'] }}</div>
                    @foreach ($section['items'] as $item)
                        <a href="{{ $item['href'] }}" class="side-link">
                            <span class="dot"></span>
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div style="padding: 14px; border-top: 1px solid rgba(255,255,255,.12);">
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout-btn">
                    <span style="width: 15px; height: 15px; border: 2px solid currentColor; border-radius: 4px; border-right-color: transparent; display: inline-block;"></span>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- MAIN --}}
    <div style="display: flex; flex-direction: column; min-width: 0;">
        <header style="position: sticky; top: 0; z-index: 5; background: rgba(250,247,241,.92); backdrop-filter: blur(8px); border-bottom: 1px solid #e7e0d6; padding: 0 28px; height: 68px; display: flex; align-items: center; gap: 20px;">
            <div style="min-width: 0;">
                <div style="font-size: 12px; color: #8a8274;">{{ $roleLabel }}</div>
                <div style="font-family: 'Lora', serif; font-weight: 600; font-size: 19px; color: #1a1712; line-height: 1.1;">@yield('page-title', 'Dashboard')</div>
            </div>
            <div style="flex: 1;"></div>
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 40px; height: 40px; border-radius: 50%; background: #1e3a8a; color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 15px;">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                <div style="line-height: 1.2;">
                    <div style="font-size: 13.5px; font-weight: 600; color: #2a251d;">{{ $user->name }}</div>
                    <div style="font-size: 11.5px; color: #8a8274;">{{ $user->username ?? $user->email }}</div>
                </div>
            </div>
        </header>

        <main style="flex: 1; padding: 28px; overflow-y: auto;">
            @yield('content')
        </main>
    </div>
</div>
@endsection

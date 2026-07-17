@extends('layouts.base')

@php
    $user = auth()->user();

    // Menu sidebar dibangun dari permission (bukan hard-code peran),
    // sehingga peran gabungan (mis. dosen + dosen_pa) otomatis benar.
    $menuSections = [];

    $akademik = [];
    if ($user->can('krs.isi')) {
        $akademik[] = ['label' => 'KRS', 'icon' => 'KR', 'href' => '#'];
        $akademik[] = ['label' => 'Jadwal Kuliah', 'icon' => 'JD', 'href' => '#'];
        $akademik[] = ['label' => 'Kartu Hasil Studi', 'icon' => 'KH', 'href' => '#'];
        $akademik[] = ['label' => 'Transkrip', 'icon' => 'TR', 'href' => '#'];
    }
    if ($akademik) {
        $menuSections[] = ['title' => 'Akademik', 'items' => $akademik];
    }

    $pengajaran = [];
    if ($user->can('nilai.input')) {
        $pengajaran[] = ['label' => 'Kelas Saya', 'icon' => 'KL', 'href' => '#'];
        $pengajaran[] = ['label' => 'Input Nilai', 'icon' => 'NL', 'href' => '#'];
    }
    if ($user->can('krs.setujui')) {
        $pengajaran[] = ['label' => 'Perwalian', 'icon' => 'PW', 'href' => '#'];
    }
    if ($pengajaran) {
        $menuSections[] = ['title' => 'Pengajaran', 'items' => $pengajaran];
    }

    $pengelolaan = [];
    if ($user->can('master.kelola')) {
        $pengelolaan[] = ['label' => 'Master Data', 'icon' => 'MD', 'href' => '#'];
    }
    if ($user->can('kurikulum.kelola')) {
        $pengelolaan[] = ['label' => 'Kurikulum', 'icon' => 'KU', 'href' => '#'];
    }
    if ($user->can('mahasiswa.kelola')) {
        $pengelolaan[] = ['label' => 'Mahasiswa', 'icon' => 'MH', 'href' => '#'];
    }
    if ($user->can('kelas.kelola')) {
        $pengelolaan[] = ['label' => 'Kelas & Jadwal', 'icon' => 'KJ', 'href' => '#'];
    }
    if ($user->can('krs.kelola')) {
        $pengelolaan[] = ['label' => 'Kelola KRS', 'icon' => 'KK', 'href' => '#'];
    }
    if ($pengelolaan) {
        $menuSections[] = ['title' => 'Pengelolaan', 'items' => $pengelolaan];
    }

    $sistem = [];
    if ($user->can('user.kelola')) {
        $sistem[] = ['label' => 'Pengguna', 'icon' => 'PG', 'href' => '#'];
    }
    if ($user->can('pengaturan.kelola')) {
        $sistem[] = ['label' => 'Pengaturan', 'icon' => 'PN', 'href' => '#'];
    }
    if ($user->can('audit.lihat')) {
        $sistem[] = ['label' => 'Log Audit', 'icon' => 'LA', 'href' => '#'];
    }
    if ($sistem) {
        $menuSections[] = ['title' => 'Sistem', 'items' => $sistem];
    }
@endphp

@section('body')
<div style="min-height: 100vh; display: grid; grid-template-columns: 260px 1fr; background: #eef1f7; animation: v3Fade .5s ease;">
    {{-- SIDEBAR --}}
    <aside style="background: linear-gradient(180deg, #1e3a8a 0%, #17265c 100%); color: #fff; display: flex; flex-direction: column; position: sticky; top: 0; height: 100vh;">
        <div style="padding: 22px 20px 18px; display: flex; align-items: center; gap: 11px;">
            <div style="background: #fff; border-radius: 11px; padding: 5px; display: grid; place-items: center;">
                <img src="{{ asset('images/logo-tazkia.jpg') }}" alt="Tazkia" style="width: 32px; height: 32px; border-radius: 7px; object-fit: cover;">
            </div>
            <div style="line-height: 1.2;">
                <div style="font-family: 'Space Grotesk', sans-serif; font-weight: 700; font-size: 14.5px;">SIAKAD</div>
                <div style="font-size: 11px; color: rgba(255,255,255,.65);">Universitas Tazkia</div>
            </div>
        </div>
        <nav style="flex: 1; overflow-y: auto; padding: 8px 12px 16px;">
            <div style="margin-bottom: 16px;">
                <div style="font-size: 10px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: rgba(255,255,255,.42); padding: 0 12px 8px;">Utama</div>
                <a href="{{ route('dashboard') }}" class="side-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <span class="icon">DB</span>
                    <span style="flex: 1;">Dashboard</span>
                </a>
            </div>
            @foreach ($menuSections as $section)
                <div style="margin-bottom: 16px;">
                    <div style="font-size: 10px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: rgba(255,255,255,.42); padding: 0 12px 8px;">{{ $section['title'] }}</div>
                    @foreach ($section['items'] as $item)
                        <a href="{{ $item['href'] }}" class="side-link">
                            <span class="icon">{{ $item['icon'] }}</span>
                            <span style="flex: 1;">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div style="padding: 14px; border-top: 1px solid rgba(255,255,255,.12);">
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout-btn">Keluar</button>
            </form>
        </div>
    </aside>

    {{-- MAIN --}}
    <div style="display: flex; flex-direction: column; min-width: 0;">
        <header style="position: sticky; top: 0; z-index: 5; background: rgba(238,241,247,.85); backdrop-filter: blur(10px); padding: 16px 30px; display: flex; align-items: center; gap: 18px;">
            {{-- search (placeholder — fungsi pencarian menyusul) --}}
            <div style="position: relative; flex: 0 1 300px;">
                <input placeholder="Cari menu, mata kuliah, mahasiswa…" style="width: 100%; padding: 11px 15px 11px 40px; font-size: 13.5px; border: 1px solid #dde1ea; border-radius: 12px; background: #fff; color: #131722;">
                <span style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); width: 14px; height: 14px; border: 2px solid #9aa2b4; border-radius: 50%;"></span>
            </div>
            <div style="flex: 1;"></div>
            <button style="width: 42px; height: 42px; border-radius: 12px; border: 1px solid #dde1ea; background: #fff; cursor: pointer; display: grid; place-items: center; position: relative;" title="Notifikasi">
                <span style="width: 15px; height: 15px; border: 2px solid #6b7280; border-radius: 50% 50% 6px 6px;"></span>
                <span style="position: absolute; top: 9px; right: 10px; width: 8px; height: 8px; border-radius: 50%; background: #e07b1f; border: 1.5px solid #fff;"></span>
            </button>
            <div style="display: flex; align-items: center; gap: 10px; background: #fff; border: 1px solid #dde1ea; padding: 5px 12px 5px 6px; border-radius: 999px;">
                <div style="width: 34px; height: 34px; border-radius: 50%; background: #1e3a8a; color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 13.5px;">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
                <div style="line-height: 1.15;">
                    <div style="font-size: 13px; font-weight: 600;">{{ $user->name }}</div>
                    <div style="font-size: 11px; color: #8b93a5;">{{ $user->username ?? $user->email }}</div>
                </div>
            </div>
        </header>

        <main style="flex: 1; padding: 8px 30px 34px; overflow-y: auto;">
            @yield('content')
        </main>
    </div>
</div>
@endsection

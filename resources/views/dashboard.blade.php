@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
    {{-- greeting --}}
    <div style="position: relative; overflow: hidden; background: linear-gradient(120deg, #1e3a8a, #16296b); color: #fff; border-radius: 18px; padding: 28px 30px; margin-bottom: 24px;">
        <div style="position: absolute; right: -40px; bottom: -60px; width: 220px; height: 220px; border-radius: 50%; background: radial-gradient(circle, rgba(224,123,31,.5), transparent 70%);"></div>
        <div style="position: relative;">
            <div style="font-size: 13px; color: rgba(255,255,255,.75); margin-bottom: 6px;">{{ now()->translatedFormat('l, j F Y') }}</div>
            <h2 style="font-family: 'Lora', serif; font-weight: 600; font-size: 26px; margin: 0 0 8px;">Assalamualaikum, {{ str(auth()->user()->name)->before(' ') }}</h2>
            <p style="margin: 0; color: rgba(255,255,255,.82); font-size: 14.5px; max-width: 56ch; line-height: 1.55;">Selamat datang di portal akademik Universitas Tazkia. Semua layanan akademik Anda tersedia melalui menu di samping.</p>
        </div>
    </div>

    {{-- stat cards (placeholder — diisi data riil saat modul terkait selesai) --}}
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px;">
        @foreach ([
            ['label' => 'Periode Aktif', 'value' => \App\Models\Periode::aktifSaatIni()?->kode ?? '—', 'hint' => \App\Models\Periode::aktifSaatIni()?->tahun_ajaran ?? 'Belum diatur'],
            ['label' => 'SKS Semester Ini', 'value' => '—', 'hint' => 'Menyusul modul KRS'],
            ['label' => 'IPS Terakhir', 'value' => '—', 'hint' => 'Menyusul modul nilai'],
            ['label' => 'IPK', 'value' => '—', 'hint' => 'Menyusul modul nilai'],
        ] as $stat)
            <div style="background: #fff; border: 1px solid #e7e0d6; border-radius: 16px; padding: 18px 20px;">
                <div style="font-size: 12.5px; color: #8a8274; margin-bottom: 10px;">{{ $stat['label'] }}</div>
                <div style="font-family: 'Lora', serif; font-weight: 600; font-size: 30px; color: #1a1712; line-height: 1;">{{ $stat['value'] }}</div>
                <div style="font-size: 12px; color: #e07b1f; font-weight: 600; margin-top: 8px;">{{ $stat['hint'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- two column --}}
    <div style="display: grid; grid-template-columns: 1.6fr 1fr; gap: 16px;">
        <div style="background: #fff; border: 1px solid #e7e0d6; border-radius: 16px; padding: 22px 24px; min-height: 300px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                <h3 style="font-family: 'Lora', serif; font-weight: 600; font-size: 17px; margin: 0; color: #1a1712;">Aktivitas Terbaru</h3>
            </div>
            <div style="border: 1.5px dashed #ddd4c5; border-radius: 14px; padding: 40px 24px; text-align: center; background: #faf7f1;">
                <div style="width: 46px; height: 46px; margin: 0 auto 14px; border-radius: 12px; background: #ece5da; display: grid; place-items: center;">
                    <span style="width: 18px; height: 18px; border: 2px solid #b0a696; border-radius: 5px; display: block;"></span>
                </div>
                <div style="font-weight: 600; font-size: 14.5px; color: #3a352c; margin-bottom: 5px;">Area konten</div>
                <p style="margin: 0 auto; font-size: 13px; color: #8a8274; max-width: 40ch; line-height: 1.5;">Konten modul akan ditampilkan di sini seiring modul-modul berikutnya selesai dibangun.</p>
            </div>
        </div>
        <div style="background: #fff; border: 1px solid #e7e0d6; border-radius: 16px; padding: 22px 24px;">
            <h3 style="font-family: 'Lora', serif; font-weight: 600; font-size: 17px; margin: 0 0 16px; color: #1a1712;">Akses cepat</h3>
            <div style="display: flex; flex-direction: column; gap: 10px;">
                @can('krs.isi')
                    <a href="#" class="quick-link">
                        <span style="flex: none; width: 34px; height: 34px; border-radius: 9px; background: #eef1fb; color: #1e3a8a; display: grid; place-items: center; font-weight: 700; font-size: 14px;">K</span>
                        <span style="font-size: 13.5px; font-weight: 600;">Isi KRS</span>
                    </a>
                @endcan
                @can('nilai.input')
                    <a href="#" class="quick-link">
                        <span style="flex: none; width: 34px; height: 34px; border-radius: 9px; background: #eef1fb; color: #1e3a8a; display: grid; place-items: center; font-weight: 700; font-size: 14px;">N</span>
                        <span style="font-size: 13.5px; font-weight: 600;">Input Nilai</span>
                    </a>
                @endcan
                @can('krs.setujui')
                    <a href="#" class="quick-link">
                        <span style="flex: none; width: 34px; height: 34px; border-radius: 9px; background: #eef1fb; color: #1e3a8a; display: grid; place-items: center; font-weight: 700; font-size: 14px;">P</span>
                        <span style="font-size: 13.5px; font-weight: 600;">Persetujuan KRS</span>
                    </a>
                @endcan
                @can('mahasiswa.kelola')
                    <a href="#" class="quick-link">
                        <span style="flex: none; width: 34px; height: 34px; border-radius: 9px; background: #eef1fb; color: #1e3a8a; display: grid; place-items: center; font-weight: 700; font-size: 14px;">M</span>
                        <span style="font-size: 13.5px; font-weight: 600;">Data Mahasiswa</span>
                    </a>
                @endcan
                <a href="#" class="quick-link">
                    <span style="flex: none; width: 34px; height: 34px; border-radius: 9px; background: #eef1fb; color: #1e3a8a; display: grid; place-items: center; font-weight: 700; font-size: 14px;">?</span>
                    <span style="font-size: 13.5px; font-weight: 600;">Panduan Penggunaan</span>
                </a>
            </div>
        </div>
    </div>
@endsection

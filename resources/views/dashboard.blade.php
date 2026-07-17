@extends('layouts.app')

@section('title', 'Dashboard')

@php
    $user = auth()->user();
    $periodeAktif = \App\Models\Periode::aktifSaatIni();
    $semesterBadge = $periodeAktif
        ? 'Semester '.ucfirst($periodeAktif->semester).' '.$periodeAktif->tahun_ajaran
        : 'Periode belum diatur';

    // CTA mengikuti aksi utama peran
    if ($user->can('krs.isi')) {
        $cta = 'Isi KRS';
    } elseif ($user->can('nilai.input')) {
        $cta = 'Input Nilai';
    } elseif ($user->can('mahasiswa.kelola')) {
        $cta = 'Kelola Data';
    } else {
        $cta = 'Lihat Laporan';
    }
@endphp

@section('content')
    {{-- greeting banner --}}
    <div style="position: relative; overflow: hidden; background: linear-gradient(115deg, #1e3a8a, #2a4bb0 70%, #17265c); color: #fff; border-radius: 22px; padding: 26px 30px; margin-bottom: 22px; display: flex; align-items: center; gap: 24px;">
        <div style="position: absolute; right: -30px; bottom: -70px; width: 240px; height: 240px; border-radius: 50%; background: radial-gradient(circle, rgba(224,123,31,.45), transparent 68%);"></div>
        <div style="position: relative; flex: 1;">
            <div style="display: inline-flex; align-items: center; gap: 7px; background: rgba(255,255,255,.15); border: 1px solid rgba(255,255,255,.22); padding: 5px 11px; border-radius: 999px; font-size: 12px; font-weight: 600; margin-bottom: 14px;">{{ $semesterBadge }}</div>
            <h2 style="font-family: 'Space Grotesk', sans-serif; font-weight: 700; font-size: 27px; margin: 0 0 8px; letter-spacing: -.4px;">Assalamualaikum, {{ str($user->name)->before(' ') }} 👋</h2>
            <p style="margin: 0; color: rgba(255,255,255,.82); font-size: 14.5px; line-height: 1.55; max-width: 60ch;">{{ now()->translatedFormat('l, j F Y') }} — selamat datang di portal akademik Universitas Tazkia.</p>
        </div>
        <a href="#" style="position: relative; flex: none; background: #e07b1f; color: #fff; font-weight: 700; font-size: 14px; padding: 13px 22px; border-radius: 13px; box-shadow: 0 12px 26px -10px rgba(224,123,31,.8); white-space: nowrap;">{{ $cta }} →</a>
    </div>

    {{-- stat cards (placeholder — terisi data riil saat modul terkait selesai) --}}
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px;">
        @foreach ([
            ['label' => 'Periode Aktif', 'value' => $periodeAktif?->kode ?? '—', 'hint' => $periodeAktif?->tahun_ajaran ?? 'Belum diatur', 'icon' => 'PR', 'bg' => '#eef1fb', 'fg' => '#1e3a8a'],
            ['label' => 'SKS Semester Ini', 'value' => '—', 'hint' => 'Menyusul modul KRS', 'icon' => 'SK', 'bg' => '#fff4ea', 'fg' => '#e07b1f'],
            ['label' => 'IPS Terakhir', 'value' => '—', 'hint' => 'Menyusul modul nilai', 'icon' => 'IP', 'bg' => '#f0fdf4', 'fg' => '#16a34a'],
            ['label' => 'IPK', 'value' => '—', 'hint' => 'Menyusul modul nilai', 'icon' => 'IK', 'bg' => '#eef1fb', 'fg' => '#1e3a8a'],
        ] as $stat)
            <div class="card" style="border-radius: 18px; padding: 18px 20px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
                    <div style="font-size: 12.5px; color: #7a8296;">{{ $stat['label'] }}</div>
                    <span style="width: 30px; height: 30px; border-radius: 9px; background: {{ $stat['bg'] }}; color: {{ $stat['fg'] }}; display: grid; place-items: center; font-size: 11px; font-weight: 700;">{{ $stat['icon'] }}</span>
                </div>
                <div class="num" style="font-size: 29px; font-weight: 700; line-height: 1; letter-spacing: -.5px;">{{ $stat['value'] }}</div>
                <div style="font-size: 12px; color: #e07b1f; font-weight: 600; margin-top: 8px;">{{ $stat['hint'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- main grid --}}
    <div style="display: grid; grid-template-columns: 1.7fr 1fr; gap: 22px; margin-bottom: 22px;">
        {{-- schedule --}}
        <div class="card">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                <h3 class="card-title">Jadwal Hari Ini</h3>
                <a href="#" style="font-size: 12.5px; font-weight: 600;">Lihat jadwal →</a>
            </div>
            <div style="border: 1.5px dashed #dde1ea; border-radius: 13px; padding: 38px 24px; text-align: center; background: #f7f9fc;">
                <div style="font-weight: 600; font-size: 14px; color: #374151; margin-bottom: 4px;">Belum ada jadwal</div>
                <p style="margin: 0 auto; font-size: 12.5px; color: #9aa2b4; max-width: 42ch; line-height: 1.5;">Jadwal kuliah Anda akan tampil di sini setelah modul penjadwalan aktif.</p>
            </div>
        </div>
        {{-- progress + trend --}}
        <div style="display: flex; flex-direction: column; gap: 22px;">
            <div class="card">
                <h3 class="card-title" style="margin-bottom: 16px;">Progres Studi</h3>
                <div style="display: flex; align-items: center; gap: 20px;">
                    <div style="flex: none; width: 92px; height: 92px; border-radius: 50%; background: conic-gradient(#e07b1f 0%, #e9edf5 0%); display: grid; place-items: center;">
                        <div style="width: 78px; height: 78px; border-radius: 50%; background: #fff; display: grid; place-items: center;">
                            <div class="num" style="font-size: 21px; font-weight: 700; line-height: 1;">0%</div>
                        </div>
                    </div>
                    <div style="flex: 1;">
                        <div class="num" style="font-size: 24px; font-weight: 700; letter-spacing: -.4px;">— / —</div>
                        <div style="font-size: 13px; color: #7a8296; margin-top: 3px; line-height: 1.4;">SKS ditempuh — menyusul modul KRS &amp; nilai</div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div style="display: flex; align-items: baseline; justify-content: space-between; margin-bottom: 16px;">
                    <h3 class="card-title">Tren IPS</h3>
                    <span style="font-size: 12px; color: #9aa2b4; font-weight: 600;">menyusul</span>
                </div>
                <div style="display: flex; align-items: flex-end; gap: 8px; height: 88px;">
                    @foreach (['Smt 1', 'Smt 2', 'Smt 3', 'Smt 4', 'Smt 5', 'Smt 6'] as $smt)
                        <div style="flex: 1; display: flex; flex-direction: column; align-items: center; gap: 7px; height: 100%; justify-content: flex-end;">
                            <div style="width: 100%; border-radius: 6px 6px 0 0; background: #e9edf5; height: 18%;"></div>
                            <div style="font-size: 10.5px; color: #9aa2b4;">{{ $smt }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- bottom grid --}}
    <div style="display: grid; grid-template-columns: 1.7fr 1fr; gap: 22px;">
        <div class="card">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                <h3 class="card-title">Pengumuman</h3>
                <a href="#" style="font-size: 12.5px; font-weight: 600;">Arsip →</a>
            </div>
            <div style="padding: 28px 0 14px; text-align: center;">
                <div style="font-weight: 600; font-size: 14px; color: #374151; margin-bottom: 4px;">Belum ada pengumuman</div>
                <p style="margin: 0 auto; font-size: 12.5px; color: #9aa2b4; max-width: 44ch; line-height: 1.5;">Pengumuman akademik dari BAAK dan program studi akan tampil di sini.</p>
            </div>
        </div>
        <div class="card">
            <h3 class="card-title" style="margin-bottom: 14px;">Tugas &amp; Tenggat</h3>
            <div style="padding: 20px 0 10px; text-align: center;">
                <div style="font-weight: 600; font-size: 14px; color: #374151; margin-bottom: 4px;">Tidak ada tenggat</div>
                <p style="margin: 0 auto; font-size: 12.5px; color: #9aa2b4; max-width: 36ch; line-height: 1.5;">Tenggat KRS, pembayaran, dan input nilai akan muncul di sini.</p>
            </div>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Dashboard')
@section('crumb-mid', 'Beranda')
@section('crumb-now', 'Dashboard')

@php
    $user = auth()->user();
    $namaDepan = str($user->name)->before(' ');
    $periode = \App\Models\Periode::aktifSaatIni();
    $labelPeriode = $periode ? 'Semester '.ucfirst($periode->semester).' '.$periode->tahun_ajaran : 'Periode belum diatur';

    if ($user->can('mahasiswa.kelola')) {
        $kpis = [
            ['Mahasiswa Aktif', number_format(\App\Models\Mahasiswa::where('status', 'aktif')->count(), 0, ',', '.'), '', '#1A4F8A', 'Seluruh prodi'],
            ['Dosen Aktif', number_format(\App\Models\Dosen::where('is_aktif', true)->count(), 0, ',', '.'), '', '#1A4F8A', number_format(\App\Models\ProgramStudi::where('is_aktif', true)->count(), 0, ',', '.').' program studi'],
            ['Kelas Dibuka', $periode ? number_format(\App\Models\KelasKuliah::where('periode_id', $periode->id)->count(), 0, ',', '.') : '—', '', '#F47920', $periode?->kode ?? 'Belum ada periode aktif'],
            ['KRS Menunggu', $periode ? number_format(\App\Models\Krs::where('periode_id', $periode->id)->where('status', 'diajukan')->count(), 0, ',', '.') : '—', '', '#F47920', 'Perlu persetujuan PA'],
        ];
    } elseif ($user->can('nilai.input')) {
        $jumlahKelas = $user->dosen && $periode
            ? \App\Models\KelasDosen::where('dosen_id', $user->dosen->id)->whereHas('kelasKuliah', fn ($q) => $q->where('periode_id', $periode->id))->count()
            : 0;
        $kpis = [
            ['Kelas Diampu', (string) $jumlahKelas, 'kelas', '#1A4F8A', 'Semester ini'],
            ['Mahasiswa Wali', $user->dosen ? (string) $user->dosen->mahasiswaWali()->count() : '0', 'mhs', '#1A4F8A', 'Perwalian aktif'],
            ['Nilai Belum Input', '—', '', '#F47920', 'Menyusul modul nilai'],
            ['Bimbingan Aktif', '—', '', '#1A4F8A', 'Menyusul modul TA'],
        ];
    } else {
        $akmTerakhir = $user->mahasiswa?->semester()->orderByDesc('periode_id')->first();
        $kpis = [
            ['IPK Kumulatif', $akmTerakhir ? number_format($akmTerakhir->ipk, 2) : '—', '/ 4.00', '#1A4F8A', $akmTerakhir ? 'Sampai '.$akmTerakhir->periode->kode : 'Belum ada riwayat'],
            ['SKS Ditempuh', $akmTerakhir ? (string) $akmTerakhir->sks_total : '—', $user->mahasiswa ? '/ '.$user->mahasiswa->kurikulum->sks_lulus : '', '#F47920', 'Menuju kelulusan'],
            ['IPS Terakhir', $akmTerakhir ? number_format($akmTerakhir->ips, 2) : '—', '', '#1A4F8A', 'Semester lalu'],
            ['Status', ucfirst($user->mahasiswa?->status ?? 'aktif'), '', '#2B8759', $labelPeriode],
        ];
    }
@endphp

@section('content')
    <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; margin-bottom: 24px; flex-wrap: wrap;">
        <div>
            <div class="kicker">— Assalamualaikum, selamat datang</div>
            <h1 style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1.15; margin: 5px 0;">{{ $namaDepan }}, ini <span class="serif" style="color: #1A4F8A;">ringkasan</span> hari ini.</h1>
            <div style="font-size: 13px; color: #5B6B7E;">{{ now()->translatedFormat('l, j F Y') }} · {{ $labelPeriode }}</div>
        </div>
        <div style="display: inline-flex; align-items: center; gap: 8px; padding: 7px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #5B6B7E;"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            {{ $labelPeriode }}
            <span class="pill {{ $periode ? 'pill-ok' : 'pill-muted' }}">{{ $periode ? 'Aktif' : 'Belum diatur' }}</span>
        </div>
    </div>

    {{-- KPI --}}
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px;">
        @foreach ($kpis as [$label, $nilai, $sufiks, $warnaBar, $sub])
            <div class="card" style="padding: 18px 20px; display: flex; flex-direction: column; gap: 10px;">
                <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">{{ $label }}</div>
                <div style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1; display: flex; align-items: baseline; gap: 4px;">{{ $nilai }}@if($sufiks)<span style="font-size: 14px; color: #5B6B7E; font-weight: 500;">{{ $sufiks }}</span>@endif</div>
                <div style="height: 4px; border-radius: 2px; background: #EEECE4; overflow: hidden;"><span style="display: block; height: 100%; border-radius: 2px; width: {{ $nilai === '—' ? '8%' : '70%' }}; background: {{ $warnaBar }};"></span></div>
                <div style="font-size: 12px; color: #5B6B7E; font-weight: 500;">{{ $sub }}</div>
            </div>
        @endforeach
    </div>

    {{-- panel bawah --}}
    <div style="display: grid; grid-template-columns: 1.55fr 1fr; gap: 20px;">
        <div class="card" style="overflow: hidden;">
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 18px 20px 14px; border-bottom: 1px solid #EEECE4;">
                <div><h3 style="font-size: 15px; font-weight: 600; margin: 0; letter-spacing: -.01em;">Jadwal Hari Ini</h3><div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ now()->translatedFormat('l, j F') }}</div></div>
            </div>
            <div style="padding: 40px 20px; text-align: center; color: #8594A6; font-size: 13px;">Jadwal akan tampil di sini setelah kelas &amp; KRS semester berjalan terisi.</div>
        </div>
        <div class="card" style="overflow: hidden;">
            <div style="padding: 18px 20px 14px; border-bottom: 1px solid #EEECE4;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Pengumuman</h3>
                <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Informasi resmi terbaru</div>
            </div>
            <div style="padding: 40px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada pengumuman.</div>
        </div>
    </div>
@endsection

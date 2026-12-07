@extends('layouts.app')

@section('title', 'Tracer Study Alumni')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Tracer Study')

@php
    $labelStatusKerja = [
        'bekerja_penuh_waktu' => 'Bekerja Penuh Waktu', 'bekerja_paruh_waktu' => 'Bekerja Paruh Waktu/Lepas',
        'wiraswasta' => 'Wiraswasta', 'melanjutkan_studi' => 'Melanjutkan Studi',
        'belum_bekerja_mencari' => 'Belum Bekerja — Mencari', 'belum_bekerja_tidak_mencari' => 'Belum Bekerja — Tidak Mencari',
    ];
    $labelKesesuaian = [
        'sangat_sesuai' => 'Sangat Sesuai', 'sesuai' => 'Sesuai', 'cukup_sesuai' => 'Cukup Sesuai',
        'kurang_sesuai' => 'Kurang Sesuai', 'tidak_sesuai' => 'Tidak Sesuai',
    ];
    $warnaPct = fn ($pct, $baik = 70) => $pct === null ? '#8594A6' : ($pct >= $baik ? '#2B8759' : ($pct >= $baik - 20 ? '#F47920' : '#C0392B'));
@endphp

@section('content')
    <x-page-header kicker="Akademik · Alumni" title="Tracer Study" em="Alumni" />

    <div class="card" style="padding: 16px 20px; margin-bottom: 22px; background: #EAF0F7;">
        <div style="font-size: 13px; line-height: 1.6;">Data dikumpulkan secara sukarela oleh alumni — respons yang belum masuk bukan berarti belum bekerja, melainkan belum sempat mengisi. Gunakan angka ini sebagai indikasi, bukan sensus lengkap.</div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px;">
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">Tingkat Respons</div>
            <div class="mono" style="font-size: 24px; font-weight: 700; color: {{ $warnaPct($ringkasan->pctResponRate, 50) }};">{{ $ringkasan->pctResponRate !== null ? $ringkasan->pctResponRate.'%' : '—' }}</div>
            <div style="font-size: 11.5px; color: #8594A6; margin-top: 4px;">{{ $ringkasan->sudahMengisi }} dari {{ $ringkasan->totalLulusan }} lulusan</div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">Bekerja/Wiraswasta</div>
            <div class="mono" style="font-size: 24px; font-weight: 700; color: {{ $warnaPct($ringkasan->pctBekerja) }};">{{ $ringkasan->pctBekerja !== null ? $ringkasan->pctBekerja.'%' : '—' }}</div>
            <div style="font-size: 11.5px; color: #8594A6; margin-top: 4px;">dari {{ $ringkasan->jumlahResponden }} responden</div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">Masa Tunggu Kerja</div>
            <div class="mono" style="font-size: 24px; font-weight: 700;">{{ $ringkasan->rataTungguBulan ?? '—' }}<span style="font-size: 14px; color: #8594A6;"> bln</span></div>
            <div style="font-size: 11.5px; color: #8594A6; margin-top: 4px;">{{ $ringkasan->pctTungguCepat !== null ? $ringkasan->pctTungguCepat.'% dapat kerja ≤6 bulan' : 'belum ada data' }}</div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">Kesesuaian Bidang Tinggi</div>
            <div class="mono" style="font-size: 24px; font-weight: 700; color: {{ $warnaPct($ringkasan->pctKesesuaianTinggi) }};">{{ $ringkasan->pctKesesuaianTinggi !== null ? $ringkasan->pctKesesuaianTinggi.'%' : '—' }}</div>
            <div style="font-size: 11.5px; color: #8594A6; margin-top: 4px;">sangat sesuai + sesuai</div>
        </div>
    </div>

    <div class="card" style="overflow: hidden;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Daftar Lulusan</h3>
            <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Status pengisian tracer study terbaru per alumnus</div>
        </div>
        @if ($lulusan->isEmpty())
            <div style="padding: 50px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada lulusan pada cakupan ini.</div>
        @else
            <table class="tbl">
                <thead><tr><th>NIM</th><th>Nama</th><th>Program Studi</th><th>Tahun Lulus</th><th>Status Terbaru</th><th>Kesesuaian Bidang</th></tr></thead>
                <tbody>
                    @foreach ($lulusan as $m)
                        @php $terbaru = $m->tracerStudy->first(); @endphp
                        <tr>
                            <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $m->nim }}</td>
                            <td style="font-weight: 600;">{{ $m->nama }}</td>
                            <td style="font-size: 12.5px;">{{ $m->programStudi->nama }}</td>
                            <td class="mono" style="font-size: 12px;">{{ $m->yudisium?->tanggal_yudisium?->year ?? '—' }}</td>
                            <td>
                                @if ($terbaru)
                                    <span class="pill pill-ok">{{ $labelStatusKerja[$terbaru->status_kerja] }}</span>
                                    <div style="font-size: 11px; color: #8594A6; margin-top: 3px;">Tahun survei {{ $terbaru->tahun_survei }}</div>
                                @else
                                    <span class="pill pill-muted">Belum Mengisi</span>
                                @endif
                            </td>
                            <td style="font-size: 12.5px;">{{ $terbaru?->kesesuaian_bidang ? $labelKesesuaian[$terbaru->kesesuaian_bidang] : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection

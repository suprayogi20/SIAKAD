@extends('layouts.app')

@section('title', 'Dashboard Eksekutif')
@section('crumb-mid', 'Beranda')
@section('crumb-now', 'Dashboard Eksekutif')

@php
    $labelStatus = [
        'aktif' => ['Aktif', '#2B8759'], 'cuti' => ['Cuti', '#DD650F'],
        'nonaktif' => ['Nonaktif', '#8594A6'], 'lulus' => ['Lulus', '#1A4F8A'],
        'drop_out' => ['Drop Out', '#C0392B'], 'undur_diri' => ['Undur Diri', '#8594A6'],
        'pindah' => ['Pindah', '#8594A6'], 'meninggal' => ['Meninggal', '#8594A6'],
    ];
    $totalStatus = $perStatus->sum();
@endphp

@section('content')
    <div style="display: flex; justify-content: space-between; align-items: flex-end; gap: 24px; margin-bottom: 24px; flex-wrap: wrap;">
        <div>
            <div class="kicker">— Ringkasan Institusi</div>
            <h1 style="font-size: 28px; font-weight: 600; letter-spacing: -.02em; line-height: 1.15; margin: 5px 0;">Dashboard <span class="serif" style="color: #1A4F8A;">Eksekutif</span></h1>
            <div style="font-size: 13px; color: #5B6B7E;">Cakupan: {{ $cakupan }} · {{ $periode?->kode ?? 'tanpa periode aktif' }}</div>
        </div>
        <span class="pill pill-info">Hanya lihat — data ringkasan</span>
    </div>

    {{-- KPI utama --}}
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px;">
        @foreach ([
            ['Mahasiswa Aktif', number_format($totalAktif, 0, ',', '.'), '#1A4F8A'],
            ['Total Lulusan', number_format($totalLulus, 0, ',', '.'), '#2B8759'],
            ['Dosen Aktif', number_format($totalDosen, 0, ',', '.'), '#1A4F8A'],
            ['IPK Rata-rata', $ipkRata ? number_format($ipkRata, 2) : '—', '#F47920'],
        ] as [$label, $nilai, $warna])
            <div class="card" style="padding: 18px 20px;">
                <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 10px;">{{ $label }}</div>
                <div class="num" style="font-size: 30px; font-weight: 700; line-height: 1; color: {{ $warna }};">{{ $nilai }}</div>
            </div>
        @endforeach
    </div>

    <div style="display: grid; grid-template-columns: 1.4fr 1fr; gap: 22px; margin-bottom: 22px;">
        {{-- distribusi per prodi --}}
        <div class="card" style="overflow: hidden;">
            <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Mahasiswa per Program Studi</h3>
            </div>
            <table class="tbl">
                <thead><tr><th>Program Studi</th><th>Aktif</th><th>Lulus</th><th>Total</th></tr></thead>
                <tbody>
                    @forelse ($perProdi as $p)
                        <tr>
                            <td style="font-weight: 600;">{{ $p->nama }} <span class="mono" style="color: #8594A6; font-size: 11px;">{{ $p->jenjang }}</span></td>
                            <td class="mono" style="color: #2B8759; font-weight: 600;">{{ number_format($p->aktif, 0, ',', '.') }}</td>
                            <td class="mono" style="color: #1A4F8A;">{{ number_format($p->lulus, 0, ',', '.') }}</td>
                            <td class="mono">{{ number_format($p->total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" style="text-align: center; color: #8594A6; padding: 30px;">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- distribusi status --}}
        <div class="card" style="padding: 20px 22px;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0 0 16px;">Distribusi Status Mahasiswa</h3>
            @forelse ($perStatus as $status => $jumlah)
                @php [$label, $warna] = $labelStatus[$status] ?? [ucfirst($status), '#8594A6']; @endphp
                <div style="margin-bottom: 12px;">
                    <div style="display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 4px;">
                        <span>{{ $label }}</span>
                        <span class="mono" style="font-weight: 600;">{{ number_format($jumlah, 0, ',', '.') }}</span>
                    </div>
                    <div style="height: 6px; border-radius: 3px; background: #EEECE4; overflow: hidden;">
                        <span style="display: block; height: 100%; width: {{ $totalStatus ? round($jumlah / $totalStatus * 100) : 0 }}%; background: {{ $warna }}; border-radius: 3px;"></span>
                    </div>
                </div>
            @empty
                <div style="color: #8594A6; font-size: 13px;">Belum ada data.</div>
            @endforelse
        </div>
    </div>

    {{-- keuangan (bila berwenang) --}}
    @if ($keuangan)
        <div class="card" style="padding: 20px 22px;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0 0 16px;">Penerimaan Keuangan · {{ $periode->kode }}</h3>
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px;">
                <div>
                    <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Nilai Tagihan</div>
                    <div class="num" style="font-size: 19px; font-weight: 700;">Rp {{ number_format($keuangan['nilai'], 0, ',', '.') }}</div>
                </div>
                <div>
                    <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Terbayar</div>
                    <div class="num" style="font-size: 19px; font-weight: 700; color: #2B8759;">Rp {{ number_format($keuangan['terbayar'], 0, ',', '.') }}</div>
                </div>
                <div>
                    <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Persentase Lunas</div>
                    <div class="num" style="font-size: 19px; font-weight: 700;">{{ $keuangan['total_tagihan'] ? round($keuangan['lunas'] / $keuangan['total_tagihan'] * 100) : 0 }}%</div>
                </div>
                <div>
                    <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Tagihan Lunas</div>
                    <div class="num" style="font-size: 19px; font-weight: 700;">{{ number_format($keuangan['lunas'], 0, ',', '.') }} / {{ number_format($keuangan['total_tagihan'], 0, ',', '.') }}</div>
                </div>
            </div>
        </div>
    @endif
@endsection

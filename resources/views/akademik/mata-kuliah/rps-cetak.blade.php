@extends('layouts.app')

@section('title', 'RPS — '.$mataKuliah->kode)
@section('crumb-mid', 'Mata Kuliah')
@section('crumb-now', 'RPS')

@section('content')
    <div class="no-print" style="display: flex; justify-content: flex-end; gap: 10px; margin-bottom: 16px;">
        <a href="{{ route('akademik.mata-kuliah.obe', $mataKuliah) }}" class="btn-secondary">← Kembali</a>
        <button class="btn-primary" onclick="window.print()">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/></svg>
            Cetak RPS
        </button>
    </div>

    <div class="card" style="padding: 28px;">
        <div style="display: flex; align-items: center; gap: 14px; padding-bottom: 16px; border-bottom: 2px solid #1A4F8A; margin-bottom: 20px;">
            <span style="width: 46px; height: 46px; border-radius: 10px; background: #1A4F8A; color: #fff; display: grid; place-items: center; font-weight: 800; font-size: 18px;">T</span>
            <div style="flex: 1;">
                <div style="font-weight: 700; font-size: 16px;">RENCANA PEMBELAJARAN SEMESTER (RPS)</div>
                <div style="font-size: 12.5px; color: #5B6B7E;">Universitas Islam Tazkia · {{ $mataKuliah->kurikulum->programStudi->nama }}</div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 20px; font-size: 12.5px;">
            <div><div style="color: #8594A6; font-size: 10.5px; text-transform: uppercase; letter-spacing: .04em;">Kode MK</div><div class="mono" style="font-weight: 600;">{{ $mataKuliah->kode }}</div></div>
            <div><div style="color: #8594A6; font-size: 10.5px; text-transform: uppercase; letter-spacing: .04em;">Mata Kuliah</div><div style="font-weight: 600;">{{ $mataKuliah->nama }}</div></div>
            <div><div style="color: #8594A6; font-size: 10.5px; text-transform: uppercase; letter-spacing: .04em;">SKS</div><div style="font-weight: 600;">{{ $mataKuliah->sks_total }}</div></div>
            <div><div style="color: #8594A6; font-size: 10.5px; text-transform: uppercase; letter-spacing: .04em;">Kurikulum</div><div style="font-weight: 600;">{{ $mataKuliah->kurikulum->kode }}</div></div>
        </div>

        @if ($mataKuliah->rps->isEmpty())
            <div style="padding: 40px 0; text-align: center; color: #8594A6; font-size: 13px;">Belum ada rencana pertemuan untuk mata kuliah ini.</div>
        @else
            <table class="tbl" style="border: 1px solid #EEECE4; font-size: 12px;">
                <thead>
                    <tr>
                        <th style="width: 32px;">Mgg</th><th>CPMK</th><th>Bahan Kajian</th><th>Metode</th>
                        <th>Pengalaman Belajar</th><th>Indikator Penilaian</th><th style="width: 60px;">Bobot</th><th>Referensi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($mataKuliah->rps as $r)
                        <tr>
                            <td class="mono" style="vertical-align: top;">{{ $r->pertemuan_ke }}</td>
                            <td class="mono" style="vertical-align: top; color: #5B6B7E;">{{ $r->cpmk?->kode ?? '—' }}</td>
                            <td style="vertical-align: top; max-width: 220px;">{{ $r->bahan_kajian }}</td>
                            <td style="vertical-align: top; max-width: 140px;">{{ $r->metode_pembelajaran ?? '—' }}</td>
                            <td style="vertical-align: top; max-width: 200px;">{{ $r->pengalaman_belajar ?? '—' }}</td>
                            <td style="vertical-align: top; max-width: 200px;">{{ $r->indikator_penilaian ?? '—' }}</td>
                            <td class="mono" style="vertical-align: top;">{{ $r->bobot_penilaian !== null ? rtrim(rtrim(number_format((float) $r->bobot_penilaian, 1), '0'), '.').'%' : '—' }}</td>
                            <td style="vertical-align: top; max-width: 160px;">{{ $r->referensi ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div style="display: flex; justify-content: flex-end; margin-top: 28px; font-size: 12.5px; color: #5B6B7E;">
            <div style="text-align: center;">
                Bogor, {{ now()->translatedFormat('j F Y') }}<br><br><br>
                <span style="border-top: 1px solid #5B6B7E; padding-top: 2px;">Ketua Program Studi</span>
            </div>
        </div>
    </div>
@endsection

@push('styles')
<style>
    @media print {
        aside, #topbar, .no-print, .flash { display: none !important; }
        body { background: #fff; }
        .card { border: none !important; }
        [style*="grid-template-columns: 248px 1fr"] { display: block !important; }
    }
</style>
@endpush

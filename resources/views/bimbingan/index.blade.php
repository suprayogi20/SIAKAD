@extends('layouts.app')

@section('title', 'Bimbingan TA')
@section('crumb-mid', 'Pengajaran')
@section('crumb-now', 'Bimbingan TA')

@php
    $labelStatus = [
        'diajukan' => ['Menunggu Persetujuan', 'pill-warn'], 'bimbingan' => ['Bimbingan', 'pill-info'],
        'sidang' => ['Sidang', 'pill-warn'], 'revisi' => ['Revisi', 'pill-danger'], 'selesai' => ['Selesai', 'pill-ok'],
    ];
@endphp

@section('content')
    <x-page-header kicker="Pengajaran · Tugas Akhir" title="Bimbingan" em="Mahasiswa" />

    @if ($daftarTa->isEmpty())
        <div class="card" style="padding: 50px; text-align: center; color: #8594A6;">Belum ada mahasiswa bimbingan.</div>
    @else
        <div style="display: flex; flex-direction: column; gap: 20px;">
            @foreach ($daftarTa as $ta)
                <div class="card" style="overflow: hidden;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 20px; border-bottom: 1px solid #EEECE4; flex-wrap: wrap;">
                        <div style="flex: 1; min-width: 240px;">
                            <div style="font-weight: 600;">{{ $ta->mahasiswa->nama }} <span class="mono" style="color: #8594A6; font-size: 12px;">({{ $ta->mahasiswa->nim }})</span></div>
                            <div style="font-size: 12.5px; color: #5B6B7E; margin-top: 2px;">{{ str($ta->judul)->limit(110) }}</div>
                        </div>
                        <span class="pill {{ $labelStatus[$ta->status][1] }}">{{ $labelStatus[$ta->status][0] }}</span>
                    </div>
                    @php $menunggu = $ta->bimbingan->where('is_disetujui', false); @endphp
                    @if ($menunggu->isEmpty())
                        <div style="padding: 16px 20px; font-size: 13px; color: #8594A6;">Tidak ada catatan bimbingan yang menunggu validasi ({{ $ta->bimbingan->where('is_disetujui', true)->count() }} tervalidasi).</div>
                    @else
                        <table class="tbl">
                            <tbody>
                                @foreach ($menunggu as $log)
                                    <tr>
                                        <td class="mono" style="font-size: 12px; width: 100px;">{{ $log->tanggal->format('d/m/Y') }}</td>
                                        <td>{{ $log->topik }}</td>
                                        <td class="td-kanan" style="width: 140px;">
                                            <form method="post" action="{{ route('bimbingan.validasi', $log) }}">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="btn-ubah">✓ Validasi</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            @endforeach
        </div>
        <div style="margin-top: 16px;">{{ $daftarTa->links('pagination.v4') }}</div>
    @endif
@endsection

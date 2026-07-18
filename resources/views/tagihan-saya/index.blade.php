@extends('layouts.app')

@section('title', 'Pembayaran SPP')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Pembayaran SPP')

@php
    $labelStatus = [
        'belum_bayar' => ['Belum Bayar', 'pill-danger'],
        'sebagian' => ['Terbayar Sebagian', 'pill-warn'],
        'lunas' => ['Lunas', 'pill-ok'],
        'dibatalkan' => ['Dibatalkan', 'pill-muted'],
    ];
@endphp

@section('content')
    <x-page-header kicker="Akademik · Keuangan" title="Pembayaran" em="SPP" />

    @if ($tagihan->isEmpty())
        <div class="card" style="padding: 50px; text-align: center; color: #8594A6;">Belum ada tagihan untuk akun Anda.</div>
    @else
        <div style="display: flex; flex-direction: column; gap: 20px;">
            @foreach ($tagihan as $t)
                <div class="card" style="overflow: hidden;">
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 16px 20px; border-bottom: 1px solid #EEECE4; flex-wrap: wrap;">
                        <div>
                            <div style="font-weight: 600;">{{ ucfirst($t->periode->semester) }} {{ $t->periode->tahun_ajaran }}</div>
                            <div class="mono" style="font-size: 11.5px; color: #8594A6;">{{ $t->nomor }} · jatuh tempo {{ $t->jatuh_tempo->format('d/m/Y') }}</div>
                        </div>
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <div style="text-align: right;">
                                <div class="mono" style="font-weight: 700; font-size: 16px;">Rp {{ number_format($t->total, 0, ',', '.') }}</div>
                                @if ($t->sisa() > 0 && $t->status !== 'dibatalkan')
                                    <div class="mono" style="font-size: 11.5px; color: #C0392B;">sisa Rp {{ number_format($t->sisa(), 0, ',', '.') }}</div>
                                @endif
                            </div>
                            <span class="pill {{ $labelStatus[$t->status][1] }}" style="font-size: 11.5px;">{{ $labelStatus[$t->status][0] }}</span>
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0;">
                        <div style="padding: 14px 20px; border-right: 1px solid #EEECE4;">
                            <div style="font-size: 11px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: #8594A6; margin-bottom: 8px;">Rincian</div>
                            @foreach ($t->detail as $d)
                                <div style="display: flex; justify-content: space-between; font-size: 13px; padding: 3px 0;">
                                    <span style="{{ $d->nominal < 0 ? 'color:#2B8759;' : '' }}">{{ $d->nama }}</span>
                                    <span class="mono" style="{{ $d->nominal < 0 ? 'color:#2B8759;' : '' }}">{{ $d->nominal < 0 ? '−' : '' }}{{ number_format(abs($d->nominal), 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>
                        <div style="padding: 14px 20px;">
                            <div style="font-size: 11px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: #8594A6; margin-bottom: 8px;">Pembayaran</div>
                            @forelse ($t->pembayaran as $p)
                                <div style="display: flex; justify-content: space-between; font-size: 13px; padding: 3px 0;">
                                    <span class="mono" style="color: #5B6B7E;">{{ $p->tanggal->format('d/m/Y') }} · {{ str_replace('_', ' ', $p->metode) }}</span>
                                    <span class="mono" style="color: #2B8759;">{{ number_format($p->nominal, 0, ',', '.') }}</span>
                                </div>
                            @empty
                                <div style="font-size: 13px; color: #8594A6;">Belum ada pembayaran. Silakan bayar melalui bagian keuangan (transfer/tunai) — pembayaran online segera hadir.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection

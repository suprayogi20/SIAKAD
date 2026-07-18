@extends('layouts.app')

@section('title', 'Detail Tagihan')
@section('crumb-mid', 'Keuangan')
@section('crumb-now', $tagihan->nomor)

@php
    $labelStatus = [
        'belum_bayar' => ['Belum Bayar', 'pill-danger'],
        'sebagian' => ['Sebagian', 'pill-warn'],
        'lunas' => ['Lunas', 'pill-ok'],
        'dibatalkan' => ['Dibatalkan', 'pill-muted'],
    ];
    $bolehTransaksi = ! in_array($tagihan->status, ['lunas', 'dibatalkan']);
@endphp

@section('content')
    <x-page-header kicker="Keuangan · {{ $tagihan->periode->kode }}" :title="$tagihan->mahasiswa->nama" em="">
        <a href="{{ route('keuangan.tagihan.index') }}" class="btn-secondary">← Kembali</a>
        @if ($bolehTransaksi)
            <button class="btn-secondary" data-modal-open="#modal-potongan">Tambah Potongan</button>
            <button class="btn-primary" data-modal-open="#modal-bayar">Catat Pembayaran</button>
        @endif
    </x-page-header>

    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px;">
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Nomor Tagihan</div>
            <div class="mono" style="font-weight: 600; font-size: 14px;">{{ $tagihan->nomor }}</div>
            <div style="font-size: 12px; color: #5B6B7E; margin-top: 4px;" class="mono">{{ $tagihan->mahasiswa->nim }}</div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Total Tagihan</div>
            <div class="mono" style="font-size: 22px; font-weight: 600;">Rp {{ number_format($tagihan->total, 0, ',', '.') }}</div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Sisa Tagihan</div>
            <div class="mono" style="font-size: 22px; font-weight: 600; color: {{ $tagihan->sisa() > 0 ? '#C0392B' : '#2B8759' }};">Rp {{ number_format($tagihan->sisa(), 0, ',', '.') }}</div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 6px;">Status</div>
            <span class="pill {{ $labelStatus[$tagihan->status][1] }}" style="font-size: 12px;">{{ $labelStatus[$tagihan->status][0] }}</span>
            <div style="font-size: 12px; color: #5B6B7E; margin-top: 8px;">Jatuh tempo {{ $tagihan->jatuh_tempo->format('d/m/Y') }}</div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <div class="card" style="overflow: hidden;">
            <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;"><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Rincian Tagihan</h3></div>
            <table class="tbl">
                <tbody>
                    @foreach ($tagihan->detail as $d)
                        <tr>
                            <td style="{{ $d->nominal < 0 ? 'color:#2B8759;' : '' }}">{{ $d->nama }}</td>
                            <td class="td-kanan mono" style="font-weight: 600; {{ $d->nominal < 0 ? 'color:#2B8759;' : '' }}">{{ $d->nominal < 0 ? '−' : '' }}Rp {{ number_format(abs($d->nominal), 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                    <tr style="background: #FCFBF7;">
                        <td style="font-weight: 700;">Total</td>
                        <td class="td-kanan mono" style="font-weight: 700;">Rp {{ number_format($tagihan->total, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="card" style="overflow: hidden;">
            <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;"><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Riwayat Pembayaran</h3></div>
            @if ($tagihan->pembayaran->isEmpty())
                <div style="padding: 40px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada pembayaran.</div>
            @else
                <table class="tbl">
                    <thead><tr><th>Tanggal</th><th>Metode</th><th>Referensi</th><th>Pencatat</th><th class="th-kanan">Nominal</th></tr></thead>
                    <tbody>
                        @foreach ($tagihan->pembayaran as $p)
                            <tr>
                                <td class="mono" style="font-size: 12px;">{{ $p->tanggal->format('d/m/Y') }}</td>
                                <td><span class="pill pill-info">{{ str_replace('_', ' ', $p->metode) }}</span></td>
                                <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $p->referensi ?? '—' }}</td>
                                <td style="font-size: 12.5px;">{{ $p->pencatat?->name ?? '—' }}</td>
                                <td class="td-kanan mono" style="font-weight: 600; color: #2B8759;">Rp {{ number_format($p->nominal, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    <x-modal-form id="modal-bayar" title="Catat Pembayaran" subtitle="Sisa tagihan: Rp {{ number_format($tagihan->sisa(), 0, ',', '.') }}" :action="route('keuangan.tagihan.bayar', $tagihan)" lebar="500px">
        <x-field label="Nominal (Rp)" name="nominal" type="number" :required="true" :value="$tagihan->sisa()" />
        <x-select label="Metode" name="metode" :required="true">
            <option value="transfer">Transfer Bank</option>
            <option value="tunai">Tunai</option>
            <option value="virtual_account">Virtual Account</option>
            <option value="lainnya">Lainnya</option>
        </x-select>
        <x-field label="Tanggal Bayar" name="tanggal" type="date" :required="true" :value="now()->toDateString()" />
        <x-field label="No. Referensi" name="referensi" placeholder="No. bukti transfer (opsional)" />
        <x-field label="Keterangan" name="keterangan" :span="true" placeholder="Opsional" />
    </x-modal-form>

    <x-modal-form id="modal-potongan" title="Tambah Potongan" subtitle="Beasiswa / dispensasi — mengurangi total tagihan." :action="route('keuangan.tagihan.potongan', $tagihan)" lebar="460px">
        <x-field label="Nama Potongan" name="nama" :required="true" :span="true" placeholder="mis. Beasiswa Prestasi 50%" />
        <x-field label="Nominal (Rp)" name="nominal" type="number" :required="true" :span="true" />
    </x-modal-form>
@endsection

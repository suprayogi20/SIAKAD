@extends('layouts.app')

@section('title', 'Tagihan Mahasiswa')
@section('crumb-mid', 'Keuangan')
@section('crumb-now', 'Tagihan')

@php
    $labelStatus = [
        'belum_bayar' => ['Belum Bayar', 'pill-danger'],
        'sebagian' => ['Sebagian', 'pill-warn'],
        'lunas' => ['Lunas', 'pill-ok'],
        'dibatalkan' => ['Dibatalkan', 'pill-muted'],
    ];
@endphp

@section('content')
    <x-page-header kicker="Keuangan · Penerimaan" title="Tagihan" em="Mahasiswa">
        <button class="btn-primary" data-modal-open="#modal-generate">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Generate Tagihan
        </button>
    </x-page-header>

    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 22px;">
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">Total Tagihan</div>
            <div class="mono" style="font-size: 24px; font-weight: 600;">{{ number_format($ringkasan['total'], 0, ',', '.') }}</div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">Sudah Lunas</div>
            <div class="mono" style="font-size: 24px; font-weight: 600; color: #2B8759;">{{ number_format($ringkasan['lunas'], 0, ',', '.') }}</div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">Nilai Tagihan</div>
            <div class="mono" style="font-size: 20px; font-weight: 600;">Rp {{ number_format($ringkasan['nominal'], 0, ',', '.') }}</div>
        </div>
        <div class="card" style="padding: 18px 20px;">
            <div style="font-size: 12px; color: #5B6B7E; margin-bottom: 8px;">Terbayar</div>
            <div class="mono" style="font-size: 20px; font-weight: 600; color: #2B8759;">Rp {{ number_format($ringkasan['terbayar'], 0, ',', '.') }}</div>
        </div>
    </div>

    <x-tabel title="Daftar Tagihan" :paginator="$tagihan">
        <x-slot:filter>
            <div style="display: flex; align-items: center; gap: 8px; background: #F2EFE7; padding: 9px 12px; border-radius: 8px; flex: 1; max-width: 220px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #5B6B7E; flex: none;"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input name="cari" value="{{ request('cari') }}" placeholder="Cari nama / NIM…" style="border: none; outline: none; background: transparent; flex: 1; font-size: 13px; min-width: 0;">
            </div>
            <select name="periode_id" onchange="this.form.submit()" style="padding: 9px 10px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; cursor: pointer;">
                @foreach ($periode as $p)
                    <option value="{{ $p->id }}" @selected($periodeId == $p->id)>{{ $p->kode }}</option>
                @endforeach
            </select>
            <select name="status" onchange="this.form.submit()" style="padding: 9px 10px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; cursor: pointer;">
                <option value="">Semua Status</option>
                @foreach ($labelStatus as $nilai => [$label, $kelas])
                    <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
        </x-slot:filter>
        <x-slot:head>
            <th>Nomor</th><th>Mahasiswa</th><th>Total</th><th>Jatuh Tempo</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($tagihan as $t)
            <tr>
                <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $t->nomor }}</td>
                <td>
                    <div style="font-weight: 600;">{{ $t->mahasiswa->nama }}</div>
                    <div style="font-size: 11.5px; color: #8594A6;" class="mono">{{ $t->mahasiswa->nim }} · {{ $t->mahasiswa->programStudi->nama }}</div>
                </td>
                <td class="mono" style="font-weight: 600;">Rp {{ number_format($t->total, 0, ',', '.') }}</td>
                <td class="mono" style="font-size: 12px; {{ $t->status !== 'lunas' && $t->jatuh_tempo->isPast() ? 'color:#C0392B;font-weight:600;' : 'color:#5B6B7E;' }}">{{ $t->jatuh_tempo->format('d/m/Y') }}</td>
                <td><span class="pill {{ $labelStatus[$t->status][1] }}">{{ $labelStatus[$t->status][0] }}</span></td>
                <td class="td-kanan">
                    <a href="{{ route('keuangan.tagihan.show', $t) }}" class="btn-ubah">Detail</a>
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <button class="btn-primary" data-modal-open="#modal-generate">Generate Tagihan</button>
        </x-slot:kosong>
    </x-tabel>

    <x-modal-form id="modal-generate" title="Generate Tagihan Massal" subtitle="Tagihan dibuat untuk mahasiswa aktif yang belum punya tagihan pada periode terpilih, sesuai tarif yang berlaku." :action="route('keuangan.tagihan.generate')" lebar="520px">
        <x-select label="Periode" name="periode_id" :required="true">
            @foreach ($periode as $p)
                <option value="{{ $p->id }}" @selected(old('periode_id', $periodeId) == $p->id)>{{ $p->kode }}</option>
            @endforeach
        </x-select>
        <x-field label="Jatuh Tempo" name="jatuh_tempo" type="date" :required="true" />
        <x-select label="Program Studi (opsional)" name="program_studi_id">
            <option value="">Semua prodi</option>
            @foreach ($programStudi as $prodi)
                <option value="{{ $prodi->id }}">{{ $prodi->nama }}</option>
            @endforeach
        </x-select>
        <x-field label="Angkatan (opsional)" name="angkatan" type="number" placeholder="Kosong = semua" />
    </x-modal-form>
@endsection

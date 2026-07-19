@extends('layouts.app')

@section('title', 'Permohonan Surat')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Permohonan Surat')

@php
    $labelStatus = [
        'diajukan' => ['Menunggu', 'pill-warn'],
        'disetujui' => ['Disetujui', 'pill-ok'],
        'ditolak' => ['Ditolak', 'pill-danger'],
    ];
@endphp

@section('content')
    <x-page-header kicker="Akademik · Layanan" title="Permohonan" em="Surat" />

    <x-tabel title="Antrean Permohonan Surat" :paginator="$dokumen">
        <x-slot:filter>
            <div style="display: flex; align-items: center; gap: 8px; background: #F2EFE7; padding: 9px 12px; border-radius: 8px; flex: 1; max-width: 220px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #5B6B7E; flex: none;"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input name="cari" value="{{ request('cari') }}" placeholder="Cari nama / NIM…" style="border: none; outline: none; background: transparent; flex: 1; font-size: 13px; min-width: 0;">
            </div>
            <select name="status" onchange="this.form.submit()" style="padding: 9px 10px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; cursor: pointer;">
                <option value="">Semua Status</option>
                @foreach ($labelStatus as $nilai => [$label, $kelas])
                    <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
        </x-slot:filter>
        <x-slot:head>
            <th>Mahasiswa</th><th>Jenis</th><th>Keperluan</th><th>Diajukan</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($dokumen as $d)
            <tr>
                <td>
                    <div style="font-weight: 600;">{{ $d->mahasiswa->nama }}</div>
                    <div class="mono" style="font-size: 11.5px; color: #8594A6;">{{ $d->mahasiswa->nim }} · {{ $d->mahasiswa->programStudi->nama }}</div>
                </td>
                <td style="font-size: 12.5px;">{{ $d->namaJenis() }}</td>
                <td style="font-size: 12.5px; color: #5B6B7E; max-width: 220px;">{{ $d->keperluan }}</td>
                <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $d->created_at->format('d/m/Y') }}</td>
                <td>
                    <span class="pill {{ $labelStatus[$d->status][1] }}">{{ $labelStatus[$d->status][0] }}</span>
                    @if ($d->nomor)<div class="mono" style="font-size: 11px; color: #8594A6;">{{ $d->nomor }}</div>@endif
                </td>
                <td class="td-kanan">
                    @if ($d->status === 'diajukan')
                        <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                            <button class="btn-ubah" data-form="#modal-setujui" data-judul="Setujui Surat — {{ $d->mahasiswa->nim }}"
                                    data-action="{{ route('akademik.dokumen.setujui', $d) }}" data-method="PATCH">Setujui</button>
                            <button class="btn-hapus" data-form="#modal-tolak" data-judul="Tolak — {{ $d->mahasiswa->nim }}"
                                    data-action="{{ route('akademik.dokumen.tolak', $d) }}" data-method="PATCH">Tolak</button>
                        </div>
                    @else
                        <span style="color: #8594A6; font-size: 12px;">{{ $d->pemroses?->name ?? '—' }}</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-tabel>

    <x-modal-form id="modal-setujui" title="Setujui & Beri Nomor" subtitle="Surat siap dicetak mahasiswa setelah disetujui." :action="'#'" lebar="460px">
        <x-field label="Nomor Surat" name="nomor" :required="true" :span="true" placeholder="mis. 001/BAAK/SKA/VII/2026" />
    </x-modal-form>

    <x-modal-form id="modal-tolak" title="Tolak Permohonan" :action="'#'" lebar="460px">
        <x-textarea label="Alasan Penolakan" name="catatan_admin" :required="true" placeholder="mis. Data tidak sesuai, silakan ajukan ulang…" />
    </x-modal-form>
@endsection

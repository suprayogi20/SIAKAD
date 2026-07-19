@extends('layouts.app')

@section('title', 'Permohonan Surat')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Permohonan Surat')

@php
    $labelStatus = [
        'diajukan' => ['Menunggu Proses', 'pill-warn'],
        'disetujui' => ['Disetujui', 'pill-ok'],
        'ditolak' => ['Ditolak', 'pill-danger'],
    ];
@endphp

@section('content')
    <x-page-header kicker="Akademik · Layanan" title="Permohonan" em="Surat">
        <button class="btn-primary" data-modal-open="#modal-ajukan">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Ajukan Surat
        </button>
    </x-page-header>

    <x-tabel title="Riwayat Permohonan" :paginator="$dokumen">
        <x-slot:head>
            <th>Jenis Surat</th><th>Keperluan</th><th>Diajukan</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($dokumen as $d)
            <tr>
                <td style="font-weight: 600;">{{ $d->namaJenis() }}</td>
                <td style="font-size: 12.5px; color: #5B6B7E;">{{ $d->keperluan }}</td>
                <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $d->created_at->format('d/m/Y') }}</td>
                <td>
                    <span class="pill {{ $labelStatus[$d->status][1] }}">{{ $labelStatus[$d->status][0] }}</span>
                    @if ($d->status === 'ditolak' && $d->catatan_admin)
                        <div style="font-size: 11.5px; color: #C0392B; margin-top: 4px;">{{ $d->catatan_admin }}</div>
                    @endif
                </td>
                <td class="td-kanan">
                    @if ($d->status === 'disetujui')
                        <a href="{{ route('surat.cetak', $d) }}" target="_blank" class="btn-ubah">Cetak Surat</a>
                    @else
                        <span style="color: #8594A6; font-size: 12px;">—</span>
                    @endif
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <button class="btn-primary" data-modal-open="#modal-ajukan">Ajukan Surat</button>
        </x-slot:kosong>
    </x-tabel>

    <x-modal-form id="modal-ajukan" title="Ajukan Permohonan Surat" subtitle="Surat diproses BAAK dan dapat dicetak setelah disetujui." :action="route('surat.store')" lebar="520px">
        <x-select label="Jenis Surat" name="jenis" :required="true" :span="true">
            <option value="">— Pilih jenis surat —</option>
            @foreach ($jenisSurat as $nilai => $label)
                <option value="{{ $nilai }}" @selected(old('jenis') === $nilai)>{{ $label }}</option>
            @endforeach
        </x-select>
        <x-field label="Keperluan" name="keperluan" :required="true" :span="true" placeholder="mis. Pengurusan beasiswa" />
        <x-textarea label="Keterangan Tambahan" name="keterangan" placeholder="Opsional" />
    </x-modal-form>
@endsection

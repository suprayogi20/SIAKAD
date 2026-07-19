@extends('layouts.app')

@section('title', 'Kelola Tugas Akhir')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Tugas Akhir')

@php
    $labelStatus = [
        'diajukan' => ['Diajukan', 'pill-warn'], 'bimbingan' => ['Bimbingan', 'pill-info'],
        'sidang' => ['Sidang', 'pill-warn'], 'revisi' => ['Revisi', 'pill-danger'],
        'selesai' => ['Selesai', 'pill-ok'], 'dibatalkan' => ['Dibatalkan', 'pill-muted'],
    ];
@endphp

@section('content')
    <x-page-header kicker="Akademik · Tugas Akhir" title="Kelola" em="Tugas Akhir" />

    <x-tabel title="Daftar Tugas Akhir" :sub="'Syarat sidang: minimal '.$minBimbingan.'× bimbingan tervalidasi'" :paginator="$daftarTa">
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
            <th>Mahasiswa</th><th>Judul</th><th>Pembimbing</th><th>Bimbingan</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($daftarTa as $ta)
            <tr>
                <td>
                    <div style="font-weight: 600;">{{ $ta->mahasiswa->nama }}</div>
                    <div class="mono" style="font-size: 11.5px; color: #8594A6;">{{ $ta->mahasiswa->nim }} · {{ $ta->mahasiswa->programStudi->nama }}</div>
                </td>
                <td style="max-width: 320px; font-size: 12.5px;">{{ str($ta->judul)->limit(90) }}</td>
                <td style="font-size: 12.5px;">{{ collect([$ta->pembimbing1?->nama, $ta->pembimbing2?->nama])->filter()->implode(', ') ?: '—' }}</td>
                <td><span class="pill {{ $ta->bimbingan_valid >= $minBimbingan ? 'pill-ok' : 'pill-muted' }} mono">{{ $ta->bimbingan_valid }}/{{ $minBimbingan }}</span></td>
                <td><span class="pill {{ $labelStatus[$ta->status][1] }}">{{ $labelStatus[$ta->status][0] }}</span>
                    @if ($ta->nilai_huruf)<span class="pill pill-ok mono">{{ $ta->nilai_huruf }}</span>@endif
                </td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        @if ($ta->status === 'diajukan')
                            <button class="btn-ubah" data-form="#modal-setujui" data-judul="Setujui & Plot Pembimbing — {{ $ta->mahasiswa->nim }}"
                                    data-action="{{ route('akademik.ta.setujui', $ta) }}" data-method="PATCH">Setujui</button>
                        @elseif (in_array($ta->status, ['bimbingan', 'revisi']))
                            <button class="btn-ubah" style="background: #FEF1E6; color: #DD650F;" data-form="#modal-sidang" data-judul="Jadwalkan Sidang — {{ $ta->mahasiswa->nim }}"
                                    data-action="{{ route('akademik.ta.sidang', $ta) }}" data-method="PATCH">Sidang</button>
                        @elseif ($ta->status === 'sidang')
                            <button class="btn-ubah" data-form="#modal-hasil" data-judul="Hasil Sidang — {{ $ta->mahasiswa->nim }}"
                                    data-action="{{ route('akademik.ta.hasil', $ta) }}" data-method="PATCH">Input Hasil</button>
                        @endif
                    </div>
                </td>
            </tr>
        @endforeach
    </x-tabel>

    <x-modal-form id="modal-setujui" title="Setujui & Plot Pembimbing" :action="'#'" lebar="500px">
        <x-select label="Pembimbing 1" name="pembimbing1_id" :required="true" :span="true">
            <option value="">— Pilih dosen —</option>
            @foreach ($dosen as $d)<option value="{{ $d->id }}">{{ $d->nama }}</option>@endforeach
        </x-select>
        <x-select label="Pembimbing 2" name="pembimbing2_id" :span="true">
            <option value="">— Tidak ada —</option>
            @foreach ($dosen as $d)<option value="{{ $d->id }}">{{ $d->nama }}</option>@endforeach
        </x-select>
    </x-modal-form>

    <x-modal-form id="modal-sidang" title="Jadwalkan Sidang" :action="'#'" lebar="520px">
        <x-field label="Jadwal Sidang" name="jadwal_sidang" type="datetime-local" :required="true" />
        <x-select label="Ruang" name="ruang_sidang_id">
            <option value="">— Online / tanpa ruang —</option>
            @foreach ($ruang as $r)<option value="{{ $r->id }}">{{ $r->kode }}</option>@endforeach
        </x-select>
        <x-select label="Penguji 1" name="penguji1_id" :required="true">
            <option value="">— Pilih dosen —</option>
            @foreach ($dosen as $d)<option value="{{ $d->id }}">{{ $d->nama }}</option>@endforeach
        </x-select>
        <x-select label="Penguji 2" name="penguji2_id">
            <option value="">— Tidak ada —</option>
            @foreach ($dosen as $d)<option value="{{ $d->id }}">{{ $d->nama }}</option>@endforeach
        </x-select>
    </x-modal-form>

    <x-modal-form id="modal-hasil" title="Hasil Sidang" subtitle="Nilai dikonversi otomatis ke huruf sesuai skala." :action="'#'" lebar="480px">
        <x-field label="Nilai Sidang (0–100)" name="nilai_sidang" type="number" :required="true" />
        <x-select label="Keputusan" name="keputusan" :required="true">
            <option value="selesai">Lulus Sidang (Selesai)</option>
            <option value="revisi">Revisi</option>
        </x-select>
        <x-textarea label="Catatan" name="catatan" placeholder="Catatan penguji (opsional)" />
    </x-modal-form>
@endsection

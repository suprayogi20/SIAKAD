@extends('layouts.app')

@section('title', 'Kalender Akademik')
@section('crumb-mid', 'Master Data')
@section('crumb-now', 'Kalender Akademik')

@php
    $namaKegiatan = [
        'herregistrasi' => 'Herregistrasi', 'krs' => 'Pengisian KRS', 'perubahan_krs' => 'Perubahan KRS',
        'perkuliahan' => 'Perkuliahan', 'uts' => 'UTS', 'uas' => 'UAS', 'input_nilai' => 'Input Nilai',
        'yudisium' => 'Yudisium', 'wisuda' => 'Wisuda', 'libur' => 'Libur', 'lainnya' => 'Lainnya',
    ];
@endphp

@section('content')
    <x-page-header kicker="Master Data · Akademik" title="Kalender" em="Akademik">
        <a href="{{ route('master.periode.index') }}" class="btn-secondary">Kelola Periode</a>
        <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Agenda">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Agenda
        </button>
    </x-page-header>

    <x-tabel title="Agenda Kalender" sub="Rentang tanggal ini menjadi gerbang validasi modul (KRS, nilai, dsb.)" :paginator="$kalender">
        <x-slot:head>
            <th>Periode</th><th>Kegiatan</th><th>Keterangan</th><th>Mulai</th><th>Selesai</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($kalender as $k)
            <tr>
                <td class="mono" style="font-size: 12px;">{{ $k->periode->kode }}</td>
                <td><span class="pill pill-info">{{ $namaKegiatan[$k->kegiatan] ?? $k->kegiatan }}</span></td>
                <td style="color: #5B6B7E;">{{ $k->keterangan ?? '—' }}</td>
                <td class="mono" style="font-size: 12px;">{{ $k->mulai->format('d/m/Y H:i') }}</td>
                <td class="mono" style="font-size: 12px;">{{ $k->selesai->format('d/m/Y H:i') }}</td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Agenda"
                                data-action="{{ route('master.kalender-akademik.update', $k) }}" data-method="PUT"
                                data-f-periode-id="{{ $k->periode_id }}" data-f-kegiatan="{{ $k->kegiatan }}"
                                data-f-keterangan="{{ $k->keterangan }}"
                                data-f-mulai="{{ $k->mulai->format('Y-m-d\TH:i') }}" data-f-selesai="{{ $k->selesai->format('Y-m-d\TH:i') }}">Ubah</button>
                        <button class="btn-hapus" data-hapus="{{ route('master.kalender-akademik.destroy', $k) }}" data-nama="agenda {{ $namaKegiatan[$k->kegiatan] ?? $k->kegiatan }} {{ $k->periode->kode }}">Hapus</button>
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Agenda">Tambah Agenda</button>
        </x-slot:kosong>
    </x-tabel>

    <x-modal-form title="Tambah Agenda" subtitle="Rentang waktu kegiatan pada periode terpilih." :action="route('master.kalender-akademik.store')" lebar="520px">
        <x-select label="Periode" name="periode_id" :required="true" :span="true">
            <option value="">— Pilih periode —</option>
            @foreach ($periode as $p)
                <option value="{{ $p->id }}" @selected(old('periode_id') == $p->id)>{{ $p->kode }} — {{ $p->tahun_ajaran }} {{ ucfirst($p->semester) }}</option>
            @endforeach
        </x-select>
        <x-select label="Kegiatan" name="kegiatan" :required="true" :span="true">
            @foreach ($namaKegiatan as $nilai => $label)
                <option value="{{ $nilai }}" @selected(old('kegiatan') === $nilai)>{{ $label }}</option>
            @endforeach
        </x-select>
        <x-field label="Keterangan" name="keterangan" :span="true" placeholder="Opsional" />
        <x-field label="Mulai" name="mulai" type="datetime-local" :required="true" />
        <x-field label="Selesai" name="selesai" type="datetime-local" :required="true" />
    </x-modal-form>
@endsection

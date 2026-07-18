@extends('layouts.app')

@section('title', 'Fakultas')
@section('crumb-mid', 'Master Data')
@section('crumb-now', 'Fakultas')

@section('content')
    <x-page-header kicker="Master Data · Kelembagaan" title="Data" em="Fakultas">
        <a href="{{ route('master.program-studi.index') }}" class="btn-secondary">Program Studi →</a>
        <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Fakultas">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Fakultas
        </button>
    </x-page-header>

    <x-tabel title="Daftar Fakultas" :paginator="$fakultas">
        <x-slot:head>
            <th>Kode</th><th>Nama Fakultas</th><th>Jumlah Prodi</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($fakultas as $f)
            <tr>
                <td class="mono" style="color: #5B6B7E; font-size: 12px;">{{ $f->kode }}</td>
                <td style="font-weight: 600;">{{ $f->nama }}</td>
                <td>{{ $f->program_studi_count }} prodi</td>
                <td><span class="pill {{ $f->is_aktif ? 'pill-ok' : 'pill-muted' }}">{{ $f->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Fakultas"
                                data-action="{{ route('master.fakultas.update', $f) }}" data-method="PUT"
                                data-f-kode="{{ $f->kode }}" data-f-nama="{{ $f->nama }}" data-f-nama-en="{{ $f->nama_en }}"
                                data-f-is-aktif="{{ $f->is_aktif ? 1 : 0 }}">Ubah</button>
                        <button class="btn-hapus" data-hapus="{{ route('master.fakultas.destroy', $f) }}" data-nama="{{ $f->nama }}">Hapus</button>
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Fakultas">Tambah Fakultas</button>
        </x-slot:kosong>
    </x-tabel>

    <x-modal-form title="Tambah Fakultas" subtitle="Lengkapi data fakultas di bawah ini." :action="route('master.fakultas.store')" lebar="480px">
        <x-field label="Kode" name="kode" :required="true" placeholder="mis. FEB" />
        <x-field label="Nama Fakultas" name="nama" :required="true" :span="true" placeholder="mis. Fakultas Ekonomi dan Bisnis Islam" />
        <x-field label="Nama (Inggris)" name="nama_en" :span="true" />
        <x-checkbox name="is_aktif"><span style="font-weight: 600;">Fakultas aktif</span></x-checkbox>
    </x-modal-form>
@endsection

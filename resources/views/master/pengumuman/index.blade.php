@extends('layouts.app')

@section('title', 'Pengumuman')
@section('crumb-mid', 'Master Data')
@section('crumb-now', 'Pengumuman')

@php
    $peranList = ['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen', 'kaprodi' => 'Kaprodi', 'dekan' => 'Dekan'];
@endphp

@section('content')
    <x-page-header kicker="Master Data · Komunikasi" title="Data" em="Pengumuman">
        <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Pengumuman">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Pengumuman
        </button>
    </x-page-header>

    <div class="card" style="padding: 16px 20px; margin-bottom: 20px; background: #EAF0F7;">
        <div style="font-size: 13px; line-height: 1.6;">Pengumuman aktif tampil di dashboard pengguna sasaran &amp; langsung dikirim sebagai notifikasi (bell + e-mail) saat dipublikasikan. Kosongkan "Peran Sasaran"/"Program Studi" untuk menjangkau semua pengguna.</div>
    </div>

    <x-tabel title="Daftar Pengumuman" :paginator="$pengumumanList">
        <x-slot:head>
            <th>Judul</th><th>Sasaran</th><th>Berlaku Sampai</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($pengumumanList as $p)
            <tr>
                <td>
                    <div style="font-weight: 600; font-size: 13.5px;">{{ $p->judul }}</div>
                    <div style="font-size: 11.5px; color: #8594A6;">{{ \Illuminate\Support\Str::limit($p->isi, 70) }} · {{ $p->dibuatOleh?->name ?? 'Sistem' }}</div>
                </td>
                <td>
                    {{ $peranList[$p->target_role] ?? 'Semua peran' }}{{ $p->programStudi ? ' · '.$p->programStudi->nama : '' }}
                </td>
                <td class="mono" style="font-size: 12px;">{{ $p->berlaku_sampai?->format('d/m/Y') ?? 'Tanpa batas' }}</td>
                <td><span class="pill {{ $p->is_aktif ? 'pill-ok' : 'pill-muted' }}">{{ $p->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Pengumuman"
                                data-action="{{ route('master.pengumuman.update', $p) }}" data-method="PUT"
                                data-f-judul="{{ $p->judul }}" data-f-isi="{{ $p->isi }}" data-f-target-role="{{ $p->target_role }}"
                                data-f-program-studi-id="{{ $p->program_studi_id }}" data-f-berlaku-sampai="{{ $p->berlaku_sampai?->format('Y-m-d') }}"
                                data-f-is-aktif="{{ $p->is_aktif ? 1 : 0 }}">Ubah</button>
                        <button class="btn-hapus" data-hapus="{{ route('master.pengumuman.destroy', $p) }}" data-nama="{{ $p->judul }}">Hapus</button>
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Pengumuman">Tambah Pengumuman</button>
        </x-slot:kosong>
    </x-tabel>

    <x-modal-form title="Tambah Pengumuman" subtitle="Notifikasi dikirim segera ke sasaran saat status aktif." :action="route('master.pengumuman.store')" lebar="560px">
        <x-field label="Judul" name="judul" :required="true" :span="true" />
        <x-textarea label="Isi Pengumuman" name="isi" :required="true" :span="true" rows="4" />
        <x-select label="Peran Sasaran" name="target_role">
            <option value="">— Semua peran —</option>
            @foreach ($peranList as $val => $label)
                <option value="{{ $val }}" @selected(old('target_role') === $val)>{{ $label }}</option>
            @endforeach
        </x-select>
        <x-select label="Program Studi" name="program_studi_id">
            <option value="">— Semua prodi —</option>
            @foreach ($programStudi as $prodi)
                <option value="{{ $prodi->id }}" @selected(old('program_studi_id') == $prodi->id)>{{ $prodi->nama }}</option>
            @endforeach
        </x-select>
        <x-field label="Berlaku Sampai" name="berlaku_sampai" type="date" />
        <x-checkbox name="is_aktif"><span style="font-weight: 600;">Pengumuman aktif</span> — tampil &amp; kirim notifikasi.</x-checkbox>
    </x-modal-form>
@endsection

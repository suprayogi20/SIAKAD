@extends('layouts.app')

@section('title', 'Program Studi')
@section('crumb-mid', 'Master Data')
@section('crumb-now', 'Program Studi')

@section('content')
    <x-page-header kicker="Master Data · Kelembagaan" title="Program" em="Studi">
        <a href="{{ route('master.fakultas.index') }}" class="btn-secondary">Kelola Fakultas</a>
        <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Program Studi">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Prodi
        </button>
    </x-page-header>

    <x-tabel title="Daftar Program Studi" :paginator="$programStudi">
        <x-slot:head>
            <th>Kode PDDIKTI</th><th>Program Studi</th><th>Fakultas</th><th>Akreditasi</th><th>Mahasiswa</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($programStudi as $p)
            <tr>
                <td class="mono" style="color: #5B6B7E; font-size: 12px;">{{ $p->kode_pddikti }}</td>
                <td>
                    <div style="font-weight: 600; font-size: 13.5px;">{{ $p->nama }}</div>
                    <div style="font-size: 11.5px; color: #8594A6;">{{ $p->jenjang }}@if($p->gelar_lulusan) · {{ $p->gelar_lulusan }}@endif</div>
                </td>
                <td>{{ $p->fakultas->nama }}</td>
                <td>@if($p->akreditasi)<span class="pill pill-info">{{ $p->akreditasi }}</span>@else <span style="color:#8594A6;">—</span>@endif</td>
                <td>{{ number_format($p->mahasiswa_count, 0, ',', '.') }}</td>
                <td><span class="pill {{ $p->is_aktif ? 'pill-ok' : 'pill-muted' }}">{{ $p->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Program Studi"
                                data-action="{{ route('master.program-studi.update', $p) }}" data-method="PUT"
                                data-f-fakultas-id="{{ $p->fakultas_id }}" data-f-kode-pddikti="{{ $p->kode_pddikti }}"
                                data-f-nama="{{ $p->nama }}" data-f-nama-en="{{ $p->nama_en }}" data-f-jenjang="{{ $p->jenjang }}"
                                data-f-akreditasi="{{ $p->akreditasi }}" data-f-akreditasi-berlaku-sampai="{{ $p->akreditasi_berlaku_sampai?->format('Y-m-d') }}"
                                data-f-gelar-lulusan="{{ $p->gelar_lulusan }}" data-f-is-aktif="{{ $p->is_aktif ? 1 : 0 }}">Ubah</button>
                        <button class="btn-hapus" data-hapus="{{ route('master.program-studi.destroy', $p) }}" data-nama="{{ $p->nama }}">Hapus</button>
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Program Studi">Tambah Prodi</button>
        </x-slot:kosong>
    </x-tabel>

    <x-modal-form title="Tambah Program Studi" subtitle="Kode PDDIKTI wajib sesuai data di forlap." :action="route('master.program-studi.store')">
        <x-select label="Fakultas" name="fakultas_id" :required="true">
            <option value="">— Pilih fakultas —</option>
            @foreach ($fakultas as $f)
                <option value="{{ $f->id }}" @selected(old('fakultas_id') == $f->id)>{{ $f->nama }}</option>
            @endforeach
        </x-select>
        <x-field label="Kode PDDIKTI" name="kode_pddikti" :required="true" placeholder="mis. 61201" />
        <x-field label="Nama Program Studi" name="nama" :required="true" :span="true" />
        <x-field label="Nama (Inggris)" name="nama_en" :span="true" />
        <x-select label="Jenjang" name="jenjang" :required="true">
            @foreach (['S1', 'D3', 'D4', 'S2', 'S3', 'Profesi', 'Sp-1'] as $j)
                <option value="{{ $j }}" @selected(old('jenjang', 'S1') === $j)>{{ $j }}</option>
            @endforeach
        </x-select>
        <x-field label="Gelar Lulusan" name="gelar_lulusan" placeholder="mis. S.E." />
        <x-field label="Akreditasi" name="akreditasi" placeholder="mis. Unggul / Baik Sekali" />
        <x-field label="Akreditasi Berlaku s.d." name="akreditasi_berlaku_sampai" type="date" />
        <x-checkbox name="is_aktif"><span style="font-weight: 600;">Program studi aktif</span></x-checkbox>
    </x-modal-form>
@endsection

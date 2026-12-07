@extends('layouts.app')

@section('title', 'Kurikulum')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Kurikulum')

@section('content')
    <x-page-header kicker="Akademik · Kurikulum" title="Data" em="Kurikulum">
        <a href="{{ route('akademik.mata-kuliah.index') }}" class="btn-secondary">Mata Kuliah →</a>
        <a href="{{ route('akademik.cpl.index') }}" class="btn-secondary">CPL →</a>
        <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Kurikulum">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Kurikulum
        </button>
    </x-page-header>

    <x-tabel title="Daftar Kurikulum" :paginator="$kurikulum">
        @if ($programStudi->count() > 1)
            <x-slot:filter>
                <select name="program_studi_id" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; color: #0E1F33; cursor: pointer;">
                    <option value="">Semua Program Studi</option>
                    @foreach ($programStudi as $prodi)
                        <option value="{{ $prodi->id }}" @selected(request('program_studi_id') == $prodi->id)>{{ $prodi->nama }}</option>
                    @endforeach
                </select>
            </x-slot:filter>
        @endif
        <x-slot:head>
            <th>Kode</th><th>Nama Kurikulum</th><th>Program Studi</th><th>Tahun Mulai</th><th>SKS Lulus</th><th>Mata Kuliah</th><th>CPL</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($kurikulum as $k)
            <tr>
                <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $k->kode }}</td>
                <td style="font-weight: 600;">{{ $k->nama }}</td>
                <td>{{ $k->programStudi->nama }}</td>
                <td class="mono">{{ $k->tahun_mulai }}</td>
                <td class="mono">{{ $k->sks_lulus }}</td>
                <td><a href="{{ route('akademik.mata-kuliah.index', ['kurikulum_id' => $k->id]) }}">{{ $k->mata_kuliah_count }} MK →</a></td>
                <td><a href="{{ route('akademik.cpl.index', ['kurikulum_id' => $k->id]) }}">{{ $k->cpl_count }} CPL →</a></td>
                <td><span class="pill {{ $k->is_aktif ? 'pill-ok' : 'pill-muted' }}">{{ $k->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Kurikulum"
                                data-action="{{ route('akademik.kurikulum.update', $k) }}" data-method="PUT"
                                data-f-program-studi-id="{{ $k->program_studi_id }}" data-f-kode="{{ $k->kode }}" data-f-nama="{{ $k->nama }}"
                                data-f-tahun-mulai="{{ $k->tahun_mulai }}" data-f-sks-lulus="{{ $k->sks_lulus }}" data-f-is-aktif="{{ $k->is_aktif ? 1 : 0 }}">Ubah</button>
                        <button class="btn-hapus" data-hapus="{{ route('akademik.kurikulum.destroy', $k) }}" data-nama="kurikulum {{ $k->nama }}">Hapus</button>
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Kurikulum">Tambah Kurikulum</button>
        </x-slot:kosong>
    </x-tabel>

    <x-modal-form title="Tambah Kurikulum" subtitle="Mahasiswa terikat pada satu versi kurikulum." :action="route('akademik.kurikulum.store')" lebar="520px">
        <x-select label="Program Studi" name="program_studi_id" :required="true" :span="true">
            <option value="">— Pilih program studi —</option>
            @foreach ($programStudi as $prodi)
                <option value="{{ $prodi->id }}" @selected(old('program_studi_id') == $prodi->id)>{{ $prodi->nama }}</option>
            @endforeach
        </x-select>
        <x-field label="Kode" name="kode" :required="true" placeholder="mis. K2026" />
        <x-field label="Nama" name="nama" :required="true" placeholder="mis. Kurikulum OBE 2026" />
        <x-field label="Tahun Mulai" name="tahun_mulai" type="number" :required="true" :value="date('Y')" />
        <x-field label="Total SKS Lulus" name="sks_lulus" type="number" :required="true" value="144" />
        <x-checkbox name="is_aktif"><span style="font-weight: 600;">Kurikulum aktif</span> — dipakai angkatan baru.</x-checkbox>
    </x-modal-form>
@endsection

@extends('layouts.app')

@section('title', 'Data Mahasiswa')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Data Mahasiswa')

@php
    $labelStatus = [
        'aktif' => ['Aktif', 'pill-ok'], 'cuti' => ['Cuti', 'pill-warn'], 'nonaktif' => ['Nonaktif', 'pill-muted'],
        'lulus' => ['Lulus', 'pill-info'], 'drop_out' => ['Drop Out', 'pill-danger'],
        'undur_diri' => ['Undur Diri', 'pill-muted'], 'pindah' => ['Pindah', 'pill-muted'], 'meninggal' => ['Meninggal', 'pill-muted'],
    ];
@endphp

@section('content')
    <x-page-header kicker="Akademik · Kemahasiswaan" title="Data" em="Mahasiswa">
        <a href="{{ route('akademik.mahasiswa.impor') }}" class="btn-secondary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg> Impor CSV
        </a>
        <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Mahasiswa">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Mahasiswa
        </button>
    </x-page-header>

    <x-tabel title="Daftar Mahasiswa" :paginator="$mahasiswa">
        <x-slot:filter>
            <div style="display: flex; align-items: center; gap: 8px; background: #F2EFE7; padding: 9px 12px; border-radius: 8px; flex: 1; max-width: 240px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #5B6B7E; flex: none;"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input name="cari" value="{{ request('cari') }}" placeholder="Cari nama / NIM…" style="border: none; outline: none; background: transparent; flex: 1; font-size: 13px; min-width: 0;">
            </div>
            <select name="program_studi_id" onchange="this.form.submit()" style="padding: 9px 10px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; cursor: pointer;">
                <option value="">Semua Prodi</option>
                @foreach ($programStudi as $prodi)
                    <option value="{{ $prodi->id }}" @selected(request('program_studi_id') == $prodi->id)>{{ $prodi->nama }}</option>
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
            <th>NIM</th><th>Nama Mahasiswa</th><th>Program Studi</th><th>Angkatan</th><th>Dosen PA</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($mahasiswa as $m)
            <tr>
                <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $m->nim }}</td>
                <td>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <span style="flex: none; width: 34px; height: 34px; border-radius: 50%; background: #EAF0F7; color: #1A4F8A; display: grid; place-items: center; font-weight: 600; font-size: 12px;">{{ collect(explode(' ', $m->nama))->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('') }}</span>
                        <div>
                            <div style="font-weight: 600; font-size: 13.5px;">{{ $m->nama }}</div>
                            <div style="font-size: 11.5px; color: #8594A6;">{{ $m->email ?? '—' }}</div>
                        </div>
                    </div>
                </td>
                <td>{{ $m->programStudi->nama }}</td>
                <td class="mono">{{ $m->angkatan }}</td>
                <td style="font-size: 12.5px;">{{ $m->dosenPa?->nama ?? '—' }}</td>
                <td><span class="pill {{ $labelStatus[$m->status][1] ?? 'pill-muted' }}">{{ $labelStatus[$m->status][0] ?? ucfirst($m->status) }}</span></td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        @can('mahasiswa.ubah-status')
                            <button class="btn-ubah" style="background: #FEF1E6; color: #DD650F;" data-form="#modal-status" data-judul="Ubah Status — {{ $m->nim }}"
                                    data-action="{{ route('akademik.mahasiswa.status', $m) }}" data-method="PATCH"
                                    data-f-status="{{ $m->status }}">Status</button>
                        @endcan
                        <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Data Mahasiswa"
                                data-action="{{ route('akademik.mahasiswa.update', $m) }}" data-method="PUT"
                                data-f-nim="{{ $m->nim }}" data-f-nama="{{ $m->nama }}" data-f-nisn="{{ $m->nisn }}"
                                data-f-jenis-kelamin="{{ $m->jenis_kelamin }}" data-f-tempat-lahir="{{ $m->tempat_lahir }}"
                                data-f-tanggal-lahir="{{ $m->tanggal_lahir->format('Y-m-d') }}" data-f-agama="{{ $m->agama }}"
                                data-f-nama-ibu="{{ $m->nama_ibu }}" data-f-nama-ayah="{{ $m->nama_ayah }}"
                                data-f-email="{{ $m->email }}" data-f-no-hp="{{ $m->no_hp }}" data-f-asal-sekolah="{{ $m->asal_sekolah }}"
                                data-f-program-studi-id="{{ $m->program_studi_id }}" data-f-kurikulum-id="{{ $m->kurikulum_id }}"
                                data-f-dosen-pa-id="{{ $m->dosen_pa_id }}" data-f-angkatan="{{ $m->angkatan }}"
                                data-f-jalur-masuk="{{ $m->jalur_masuk }}" data-f-jenis-pendaftaran="{{ $m->jenis_pendaftaran }}"
                                data-f-tanggal-masuk="{{ $m->tanggal_masuk->format('Y-m-d') }}">Ubah</button>
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <a href="{{ route('akademik.mahasiswa.impor') }}" class="btn-primary">Impor dari CSV</a>
        </x-slot:kosong>
    </x-tabel>

    <x-modal-form title="Tambah Mahasiswa" subtitle="Akun login dibuat otomatis: username = NIM, password awal = tanggal lahir (ddmmyyyy)." :action="route('akademik.mahasiswa.store')" lebar="680px">
        <x-field label="NIM" name="nim" :required="true" />
        <x-field label="Nama Lengkap" name="nama" :required="true" />
        <x-select label="Jenis Kelamin" name="jenis_kelamin" :required="true">
            <option value="">— Pilih —</option>
            <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
            <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
        </x-select>
        <x-field label="Tanggal Lahir" name="tanggal_lahir" type="date" :required="true" />
        <x-field label="Tempat Lahir" name="tempat_lahir" />
        <x-field label="Agama" name="agama" />
        <x-field label="Nama Ibu Kandung" name="nama_ibu" :required="true" placeholder="Wajib untuk pelaporan PDDIKTI" />
        <x-field label="Nama Ayah" name="nama_ayah" />
        <x-field label="NISN" name="nisn" />
        <x-field label="Asal Sekolah" name="asal_sekolah" />
        <x-field label="Email" name="email" type="email" />
        <x-field label="No. HP" name="no_hp" />
        <x-select label="Program Studi" name="program_studi_id" :required="true">
            <option value="">— Pilih prodi —</option>
            @foreach ($programStudi as $prodi)
                <option value="{{ $prodi->id }}" @selected(old('program_studi_id') == $prodi->id)>{{ $prodi->nama }}</option>
            @endforeach
        </x-select>
        <x-select label="Kurikulum" name="kurikulum_id" :required="true">
            <option value="">— Pilih kurikulum —</option>
            @foreach (\App\Models\Kurikulum::with('programStudi')->orderByDesc('tahun_mulai')->get() as $k)
                <option value="{{ $k->id }}" @selected(old('kurikulum_id') == $k->id)>{{ $k->programStudi->nama }} — {{ $k->kode }}</option>
            @endforeach
        </x-select>
        <x-select label="Dosen PA" name="dosen_pa_id">
            <option value="">— Belum ditentukan —</option>
            @foreach (\App\Models\Dosen::where('is_aktif', true)->orderBy('nama')->get() as $d)
                <option value="{{ $d->id }}" @selected(old('dosen_pa_id') == $d->id)>{{ $d->nama }}</option>
            @endforeach
        </x-select>
        <x-field label="Angkatan" name="angkatan" type="number" :required="true" :value="date('Y')" />
        <x-select label="Jenis Pendaftaran" name="jenis_pendaftaran" :required="true">
            @foreach (['baru' => 'Mahasiswa Baru', 'pindahan' => 'Pindahan', 'alih_jenjang' => 'Alih Jenjang', 'rpl' => 'RPL'] as $nilai => $label)
                <option value="{{ $nilai }}" @selected(old('jenis_pendaftaran', 'baru') === $nilai)>{{ $label }}</option>
            @endforeach
        </x-select>
        <x-field label="Tanggal Masuk" name="tanggal_masuk" type="date" :required="true" />
        <x-field label="Jalur Masuk" name="jalur_masuk" placeholder="mis. Reguler" />
    </x-modal-form>

    @can('mahasiswa.ubah-status')
        <x-modal-form id="modal-status" title="Ubah Status Mahasiswa" subtitle="Perubahan dicatat ke riwayat beserta nomor SK." :action="'#'" lebar="480px">
            <x-select label="Status Baru" name="status" :required="true" :span="true">
                @foreach ($labelStatus as $nilai => [$label, $kelas])
                    @if ($nilai !== 'lulus')
                        <option value="{{ $nilai }}">{{ $label }}</option>
                    @endif
                @endforeach
            </x-select>
            <x-field label="Nomor SK" name="nomor_sk" placeholder="mis. SK/001/2026" />
            <x-field label="Tanggal SK" name="tanggal_sk" type="date" />
            <x-textarea label="Keterangan" name="keterangan" placeholder="Opsional" />
        </x-modal-form>
    @endcan
@endsection

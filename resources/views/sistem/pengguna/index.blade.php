@extends('layouts.app')

@section('title', 'Pengguna')
@section('crumb-mid', 'Sistem')
@section('crumb-now', 'Pengguna')

@php
    $labelPeran = [
        'admin' => 'Administrator', 'baak' => 'BAAK', 'kaprodi' => 'Kaprodi', 'dosen' => 'Dosen',
        'dosen_pa' => 'Dosen PA', 'mahasiswa' => 'Mahasiswa', 'keuangan' => 'Keuangan',
        'operator_pddikti' => 'Operator PDDIKTI', 'pimpinan' => 'Pimpinan',
    ];
@endphp

@section('content')
    <x-page-header kicker="Sistem · Akses" title="Manajemen" em="Pengguna">
        <button class="btn-primary" data-modal-open="#modal-tambah">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Pengguna
        </button>
    </x-page-header>

    <x-tabel title="Daftar Pengguna" :paginator="$pengguna">
        <x-slot:filter>
            <div style="display: flex; align-items: center; gap: 8px; background: #F2EFE7; padding: 9px 12px; border-radius: 8px; flex: 1; max-width: 260px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #5B6B7E; flex: none;"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input name="cari" value="{{ request('cari') }}" placeholder="Cari nama / username / email…" style="border: none; outline: none; background: transparent; flex: 1; font-size: 13px; min-width: 0;">
            </div>
            <select name="peran" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; cursor: pointer;">
                <option value="">Semua Peran</option>
                @foreach ($daftarPeran as $peran)
                    <option value="{{ $peran }}" @selected(request('peran') === $peran)>{{ $labelPeran[$peran] ?? $peran }}</option>
                @endforeach
            </select>
        </x-slot:filter>
        <x-slot:head>
            <th>Pengguna</th><th>Username</th><th>Peran</th><th>Login Terakhir</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($pengguna as $u)
            <tr>
                <td>
                    <div style="font-weight: 600;">{{ $u->name }}</div>
                    <div style="font-size: 11.5px; color: #8594A6;">{{ $u->email }}</div>
                </td>
                <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $u->username ?? '—' }}</td>
                <td>
                    @foreach ($u->roles as $r)
                        <span class="pill pill-info" style="margin: 1px;">{{ $labelPeran[$r->name] ?? $r->name }}</span>
                    @endforeach
                </td>
                <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $u->last_login_at?->translatedFormat('j M Y H:i') ?? '—' }}</td>
                <td><span class="pill {{ $u->is_aktif ? 'pill-ok' : 'pill-muted' }}">{{ $u->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="td-kanan">
                    <button class="btn-ubah" data-modal-open="#modal-ubah-{{ $u->id }}">Ubah</button>
                </td>
            </tr>
        @endforeach
    </x-tabel>

    {{-- modal tambah --}}
    <div id="modal-tambah" class="modal-backdrop @if($errors->any() && old('_ctx') === 'tambah') terbuka @endif">
        <div class="modal-card" style="max-width: 560px;">
            <div style="padding: 22px 24px 16px; border-bottom: 1px solid #EEECE4;">
                <h3 style="font-size: 19px; font-weight: 600; margin: 0 0 4px;">Tambah Pengguna</h3>
                <p style="margin: 0; font-size: 13px; color: #5B6B7E;">Akun mahasiswa sebaiknya dibuat lewat impor/tambah mahasiswa agar otomatis tertaut.</p>
            </div>
            <form method="post" action="{{ route('pengguna.store') }}">
                @csrf
                <input type="hidden" name="_ctx" value="tambah">
                <div class="modal-grid">
                    <x-field label="Nama" name="name" :required="true" :span="true" />
                    <x-field label="Username" name="username" :required="true" placeholder="NIP/NIDN/username" />
                    <x-field label="Email" name="email" type="email" :required="true" />
                    <x-field label="Password" name="password" type="password" :required="true" placeholder="Minimal 8 karakter" />
                    <div></div>
                    <div class="col-penuh">
                        <label class="lbl">Peran <span class="wajib">*</span></label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px;">
                            @foreach ($daftarPeran as $peran)
                                <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; padding: 8px 10px; border: 1px solid #EEECE4; border-radius: 8px; cursor: pointer;">
                                    <input type="checkbox" name="roles[]" value="{{ $peran }}" style="accent-color: #1A4F8A;"
                                           @checked(is_array(old('roles')) && in_array($peran, old('roles')))>
                                    {{ $labelPeran[$peran] ?? $peran }}
                                </label>
                            @endforeach
                        </div>
                        @error('roles')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="lbl">Cakupan Prodi <span style="color:#8594A6;font-weight:400;">(untuk Kaprodi)</span></label>
                        <select name="program_studi_id" class="fld">
                            <option value="">— Tidak dibatasi —</option>
                            @foreach ($programStudi as $prodi)
                                <option value="{{ $prodi->id }}" @selected(old('program_studi_id') == $prodi->id)>{{ $prodi->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="lbl">Cakupan Fakultas <span style="color:#8594A6;font-weight:400;">(untuk Dekan)</span></label>
                        <select name="fakultas_id" class="fld">
                            <option value="">— Tidak dibatasi —</option>
                            @foreach ($fakultas as $f)
                                <option value="{{ $f->id }}" @selected(old('fakultas_id') == $f->id)>{{ $f->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 10px; padding: 16px 24px; border-top: 1px solid #EEECE4;">
                    <button type="button" data-modal-close class="btn-secondary">Batal</button>
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    {{-- modal ubah per pengguna --}}
    @foreach ($pengguna as $u)
        <div id="modal-ubah-{{ $u->id }}" class="modal-backdrop @if($errors->any() && old('_ctx') === 'ubah-'.$u->id) terbuka @endif">
            <div class="modal-card" style="max-width: 560px;">
                <div style="padding: 22px 24px 16px; border-bottom: 1px solid #EEECE4;">
                    <h3 style="font-size: 19px; font-weight: 600; margin: 0 0 4px;">Ubah Pengguna — {{ $u->name }}</h3>
                    <p style="margin: 0; font-size: 13px; color: #5B6B7E;">Kosongkan password bila tidak ingin mengganti.</p>
                </div>
                <form method="post" action="{{ route('pengguna.update', $u) }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="_ctx" value="ubah-{{ $u->id }}">
                    <div class="modal-grid">
                        <div class="col-penuh">
                            <label class="lbl">Nama <span class="wajib">*</span></label>
                            <input name="name" value="{{ $u->name }}" required class="fld">
                        </div>
                        <div>
                            <label class="lbl">Username <span class="wajib">*</span></label>
                            <input name="username" value="{{ $u->username }}" required class="fld">
                        </div>
                        <div>
                            <label class="lbl">Email <span class="wajib">*</span></label>
                            <input name="email" type="email" value="{{ $u->email }}" required class="fld">
                        </div>
                        <div>
                            <label class="lbl">Password Baru</label>
                            <input name="password" type="password" placeholder="Kosongkan bila tetap" class="fld">
                        </div>
                        <div>
                            <label class="lbl">Status</label>
                            <select name="is_aktif" class="fld">
                                <option value="1" @selected($u->is_aktif)>Aktif</option>
                                <option value="0" @selected(! $u->is_aktif)>Nonaktif</option>
                            </select>
                        </div>
                        <div class="col-penuh">
                            <label class="lbl">Peran <span class="wajib">*</span></label>
                            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px;">
                                @foreach ($daftarPeran as $peran)
                                    <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; padding: 8px 10px; border: 1px solid #EEECE4; border-radius: 8px; cursor: pointer;">
                                        <input type="checkbox" name="roles[]" value="{{ $peran }}" style="accent-color: #1A4F8A;"
                                               @checked($u->hasRole($peran))>
                                        {{ $labelPeran[$peran] ?? $peran }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div>
                            <label class="lbl">Cakupan Prodi <span style="color:#8594A6;font-weight:400;">(Kaprodi)</span></label>
                            <select name="program_studi_id" class="fld">
                                <option value="">— Tidak dibatasi —</option>
                                @foreach ($programStudi as $prodi)
                                    <option value="{{ $prodi->id }}" @selected($u->program_studi_id == $prodi->id)>{{ $prodi->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="lbl">Cakupan Fakultas <span style="color:#8594A6;font-weight:400;">(Dekan)</span></label>
                            <select name="fakultas_id" class="fld">
                                <option value="">— Tidak dibatasi —</option>
                                @foreach ($fakultas as $f)
                                    <option value="{{ $f->id }}" @selected($u->fakultas_id == $f->id)>{{ $f->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: flex-end; gap: 10px; padding: 16px 24px; border-top: 1px solid #EEECE4;">
                        <button type="button" data-modal-close class="btn-secondary">Batal</button>
                        <button type="submit" class="btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection

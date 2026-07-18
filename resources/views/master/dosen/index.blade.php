@extends('layouts.app')

@section('title', 'Data Dosen')
@section('crumb-mid', 'Master Data')
@section('crumb-now', 'Data Dosen')

@section('content')
    <x-page-header kicker="Master Data · Kepegawaian" title="Data" em="Dosen">
        <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Dosen">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Dosen
        </button>
    </x-page-header>

    <x-tabel title="Daftar Dosen" :paginator="$dosen">
        <x-slot:filter>
            <div style="display: flex; align-items: center; gap: 8px; background: #F2EFE7; padding: 9px 12px; border-radius: 8px; flex: 1; max-width: 300px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #5B6B7E; flex: none;"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input name="cari" value="{{ request('cari') }}" placeholder="Cari nama atau NIDN…" style="border: none; outline: none; background: transparent; flex: 1; font-size: 13px; color: #0E1F33; min-width: 0;">
            </div>
            <select name="program_studi_id" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; color: #0E1F33; cursor: pointer;">
                <option value="">Semua Program Studi</option>
                @foreach ($programStudi as $prodi)
                    <option value="{{ $prodi->id }}" @selected(request('program_studi_id') == $prodi->id)>{{ $prodi->nama }}</option>
                @endforeach
            </select>
        </x-slot:filter>
        <x-slot:head>
            <th>NIDN</th><th>Nama Dosen</th><th>Program Studi</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($dosen as $d)
            <tr>
                <td class="mono" style="color: #5B6B7E; font-size: 12px;">{{ $d->nidn ?? $d->nidk ?? '—' }}</td>
                <td>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <span style="flex: none; width: 34px; height: 34px; border-radius: 50%; background: #EAF0F7; color: #1A4F8A; display: grid; place-items: center; font-weight: 600; font-size: 12px;">{{ collect(explode(' ', $d->nama))->filter(fn ($k) => ctype_alpha($k[0] ?? ''))->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('') }}</span>
                        <div>
                            <div style="font-weight: 600; letter-spacing: -.005em; font-size: 13.5px;">{{ $d->nama_lengkap }}</div>
                            <div style="font-size: 11.5px; color: #8594A6;">{{ $d->email ?? '—' }}</div>
                        </div>
                    </div>
                </td>
                <td>{{ $d->programStudi?->nama ?? '—' }}</td>
                <td><span class="pill {{ $d->is_aktif ? 'pill-ok' : 'pill-muted' }}">{{ $d->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Data Dosen"
                                data-action="{{ route('master.dosen.update', $d) }}" data-method="PUT"
                                data-f-nidn="{{ $d->nidn }}" data-f-nidk="{{ $d->nidk }}" data-f-nip="{{ $d->nip }}"
                                data-f-nama="{{ $d->nama }}" data-f-gelar-depan="{{ $d->gelar_depan }}" data-f-gelar-belakang="{{ $d->gelar_belakang }}"
                                data-f-jenis-kelamin="{{ $d->jenis_kelamin }}" data-f-tanggal-lahir="{{ $d->tanggal_lahir?->format('Y-m-d') }}"
                                data-f-program-studi-id="{{ $d->program_studi_id }}" data-f-status-kepegawaian="{{ $d->status_kepegawaian }}"
                                data-f-jabatan-fungsional="{{ $d->jabatan_fungsional }}" data-f-pendidikan-terakhir="{{ $d->pendidikan_terakhir }}"
                                data-f-email="{{ $d->email }}" data-f-no-hp="{{ $d->no_hp }}" data-f-is-aktif="{{ $d->is_aktif ? 1 : 0 }}">Ubah</button>
                        <button class="btn-hapus" data-hapus="{{ route('master.dosen.destroy', $d) }}" data-nama="{{ $d->nama }}">Hapus</button>
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Dosen">Tambah Dosen</button>
        </x-slot:kosong>
    </x-tabel>

    <x-modal-form title="Tambah Dosen" subtitle="Lengkapi data dosen di bawah ini." :action="route('master.dosen.store')">
        <x-field label="Nama (tanpa gelar)" name="nama" :required="true" :span="true" placeholder="mis. Ahmad Fauzan" />
        <x-field label="Gelar Depan" name="gelar_depan" placeholder="mis. Dr." />
        <x-field label="Gelar Belakang" name="gelar_belakang" placeholder="mis. M.E." />
        <x-field label="NIDN" name="nidn" placeholder="10 digit" />
        <x-field label="NIDK" name="nidk" placeholder="10 digit (opsional)" />
        <x-field label="NIP Internal" name="nip" />
        <x-select label="Jenis Kelamin" name="jenis_kelamin" :required="true">
            <option value="">— Pilih —</option>
            <option value="L" @selected(old('jenis_kelamin') === 'L')>Laki-laki</option>
            <option value="P" @selected(old('jenis_kelamin') === 'P')>Perempuan</option>
        </x-select>
        <x-field label="Tanggal Lahir" name="tanggal_lahir" type="date" />
        <x-select label="Program Studi (Homebase)" name="program_studi_id">
            <option value="">— Pilih program studi —</option>
            @foreach ($programStudi as $prodi)
                <option value="{{ $prodi->id }}" @selected(old('program_studi_id') == $prodi->id)>{{ $prodi->nama }}</option>
            @endforeach
        </x-select>
        <x-select label="Status Kepegawaian" name="status_kepegawaian" :required="true">
            <option value="tetap" @selected(old('status_kepegawaian', 'tetap') === 'tetap')>Dosen Tetap</option>
            <option value="tidak_tetap" @selected(old('status_kepegawaian') === 'tidak_tetap')>Dosen Tidak Tetap</option>
            <option value="kontrak" @selected(old('status_kepegawaian') === 'kontrak')>Kontrak</option>
        </x-select>
        <x-select label="Jabatan Fungsional" name="jabatan_fungsional">
            <option value="">— Pilih —</option>
            @foreach (['Asisten Ahli', 'Lektor', 'Lektor Kepala', 'Guru Besar'] as $jf)
                <option value="{{ $jf }}" @selected(old('jabatan_fungsional') === $jf)>{{ $jf }}</option>
            @endforeach
        </x-select>
        <x-select label="Pendidikan Terakhir" name="pendidikan_terakhir">
            <option value="">— Pilih —</option>
            <option value="S2" @selected(old('pendidikan_terakhir') === 'S2')>S2</option>
            <option value="S3" @selected(old('pendidikan_terakhir') === 'S3')>S3</option>
        </x-select>
        <x-field label="Email" name="email" type="email" placeholder="nama@tazkia.ac.id" />
        <x-field label="No. HP" name="no_hp" placeholder="08…" />
        <x-checkbox name="is_aktif"><span style="font-weight: 600;">Dosen berstatus aktif</span> — dapat mengampu kelas semester ini.</x-checkbox>
    </x-modal-form>
@endsection

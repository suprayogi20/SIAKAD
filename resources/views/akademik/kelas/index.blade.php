@extends('layouts.app')

@section('title', 'Kelas & Jadwal')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Kelas & Jadwal')

@php $hariLabel = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu']; @endphp

@section('content')
    <x-page-header kicker="Akademik · Perkuliahan" title="Kelas &" em="Jadwal">
        <a href="{{ route('akademik.beban-dosen') }}" class="btn-secondary">Beban Dosen</a>
        <button class="btn-primary" data-form="#modal-form" data-judul="Buka Kelas">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Buka Kelas
        </button>
    </x-page-header>

    <x-tabel title="Kelas Ditawarkan" sub="Jadwal divalidasi otomatis terhadap bentrok ruang & dosen" :paginator="$kelas">
        <x-slot:filter>
            <div style="display: flex; align-items: center; gap: 8px; background: #F2EFE7; padding: 9px 12px; border-radius: 8px; flex: 1; max-width: 220px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #5B6B7E; flex: none;"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <input name="cari" value="{{ request('cari') }}" placeholder="Cari mata kuliah…" style="border: none; outline: none; background: transparent; flex: 1; font-size: 13px; min-width: 0;">
            </div>
            <select name="periode_id" onchange="this.form.submit()" style="padding: 9px 10px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; cursor: pointer;">
                @foreach ($periode as $p)
                    <option value="{{ $p->id }}" @selected((request('periode_id') ?? \App\Models\Periode::aktifSaatIni()?->id) == $p->id)>{{ $p->kode }} {{ $p->is_aktif ? '· aktif' : '' }}</option>
                @endforeach
            </select>
        </x-slot:filter>
        <x-slot:head>
            <th>Mata Kuliah</th><th>Kelas</th><th>Pengampu</th><th>Jadwal</th><th>Peserta</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($kelas as $k)
            <tr>
                <td>
                    <div style="font-weight: 600; font-size: 13.5px;">{{ $k->mataKuliah->nama }}</div>
                    <div style="font-size: 11.5px; color: #8594A6;" class="mono">{{ $k->mataKuliah->kode }} · {{ $k->mataKuliah->sks_total }} SKS · {{ $k->programStudi->nama }}</div>
                </td>
                <td><span class="pill pill-info mono">{{ $k->nama }}</span></td>
                <td style="font-size: 12.5px;">
                    @forelse ($k->dosen as $kd)
                        <div style="display: flex; align-items: center; gap: 5px; margin: 1px 0;">
                            {{ $kd->dosen->nama }} <span class="mono" style="color: #8594A6; font-size: 11px;">({{ $kd->sks_diampu }} SKS)</span>
                            <form method="post" action="{{ route('akademik.kelas.dosen.hapus', [$k, $kd]) }}" style="display: inline;">@csrf @method('DELETE')<button type="submit" title="Hapus pengampu" style="border: none; background: none; color: #C0392B; cursor: pointer; font-size: 12px; padding: 0 2px;">×</button></form>
                        </div>
                    @empty <span style="color: #8594A6;">—</span> @endforelse
                    <button class="btn-ubah" style="margin-top: 3px; padding: 3px 8px; font-size: 11px;" data-form="#modal-dosen" data-judul="Tambah Pengampu — {{ $k->mataKuliah->kode }} {{ $k->nama }}" data-action="{{ route('akademik.kelas.dosen.tambah', $k) }}">+ Dosen</button>
                </td>
                <td style="font-size: 12.5px;">
                    @forelse ($k->jadwal as $j)
                        <div style="display: flex; align-items: center; gap: 5px; margin: 1px 0;" class="mono">
                            {{ $hariLabel[$j->hari] }} {{ substr($j->jam_mulai, 0, 5) }}–{{ substr($j->jam_selesai, 0, 5) }} <span style="color: #8594A6;">{{ $j->ruang?->kode ?? 'Online' }}</span>
                            <form method="post" action="{{ route('akademik.kelas.jadwal.hapus', [$k, $j]) }}" style="display: inline;">@csrf @method('DELETE')<button type="submit" title="Hapus jadwal" style="border: none; background: none; color: #C0392B; cursor: pointer; font-size: 12px; padding: 0 2px;">×</button></form>
                        </div>
                    @empty <span style="color: #8594A6;">—</span> @endforelse
                    <button class="btn-ubah" style="margin-top: 3px; padding: 3px 8px; font-size: 11px;" data-form="#modal-jadwal" data-judul="Tambah Jadwal — {{ $k->mataKuliah->kode }} {{ $k->nama }}" data-action="{{ route('akademik.kelas.jadwal.tambah', $k) }}">+ Jadwal</button>
                </td>
                <td class="mono">{{ $k->jumlah_peserta }}/{{ $k->kuota }}
                    @foreach ($k->jadwalUjian as $ujian)
                        <div style="margin-top: 3px;"><span class="pill pill-warn mono" style="font-size: 9.5px;">{{ strtoupper($ujian->jenis) }} {{ $ujian->tanggal->format('d/m') }}</span>
                        <form method="post" action="{{ route('akademik.kelas.ujian.hapus', [$k, $ujian]) }}" style="display: inline;">@csrf @method('DELETE')<button type="submit" title="Hapus jadwal ujian" style="border: none; background: none; color: #C0392B; cursor: pointer; font-size: 11px; padding: 0;">×</button></form></div>
                    @endforeach
                    <button class="btn-ubah" style="margin-top: 3px; padding: 3px 8px; font-size: 11px;" data-form="#modal-ujian" data-judul="Jadwal Ujian — {{ $k->mataKuliah->kode }} {{ $k->nama }}" data-action="{{ route('akademik.kelas.ujian.simpan', $k) }}">+ Ujian</button>
                </td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        @can('nilai.kunci')
                            <form method="post" action="{{ route('akademik.kelas.kunci-nilai', $k) }}"
                                  onsubmit="return confirm('Kunci nilai kelas {{ $k->mataKuliah->kode }} {{ $k->nama }}? Setelah dikunci, perubahan nilai hanya lewat berita acara.')">
                                @csrf
                                <button type="submit" class="btn-ubah" style="background: #FEF1E6; color: #DD650F;" title="Kunci nilai kelas">🔒 Nilai</button>
                            </form>
                        @endcan
                        <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Kelas"
                                data-action="{{ route('akademik.kelas.update', $k) }}" data-method="PUT"
                                data-f-periode-id="{{ $k->periode_id }}" data-f-mata-kuliah-id="{{ $k->mata_kuliah_id }}"
                                data-f-program-studi-id="{{ $k->program_studi_id }}" data-f-nama="{{ $k->nama }}"
                                data-f-kuota="{{ $k->kuota }}" data-f-jumlah-pertemuan-rencana="{{ $k->jumlah_pertemuan_rencana }}"
                                data-f-mode-kuliah="{{ $k->mode_kuliah }}">Ubah</button>
                        <button class="btn-hapus" data-hapus="{{ route('akademik.kelas.destroy', $k) }}" data-nama="kelas {{ $k->mataKuliah->kode }} {{ $k->nama }}">Hapus</button>
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <button class="btn-primary" data-form="#modal-form" data-judul="Buka Kelas">Buka Kelas</button>
        </x-slot:kosong>
    </x-tabel>

    <x-modal-form title="Buka Kelas" subtitle="Nama kelas paralel harus unik per mata kuliah dan periode." :action="route('akademik.kelas.store')" lebar="560px">
        <x-select label="Periode" name="periode_id" :required="true">
            @foreach ($periode as $p)
                <option value="{{ $p->id }}" @selected(old('periode_id', \App\Models\Periode::aktifSaatIni()?->id) == $p->id)>{{ $p->kode }}</option>
            @endforeach
        </x-select>
        <x-select label="Program Studi Penyelenggara" name="program_studi_id" :required="true">
            <option value="">— Pilih prodi —</option>
            @foreach ($programStudi as $prodi)
                <option value="{{ $prodi->id }}" @selected(old('program_studi_id') == $prodi->id)>{{ $prodi->nama }}</option>
            @endforeach
        </x-select>
        <x-select label="Mata Kuliah" name="mata_kuliah_id" :required="true" :span="true">
            <option value="">— Pilih mata kuliah —</option>
            @foreach ($mataKuliah as $mk)
                <option value="{{ $mk->id }}" @selected(old('mata_kuliah_id') == $mk->id)>{{ $mk->kode }} — {{ $mk->nama }} ({{ $mk->sks_total }} SKS)</option>
            @endforeach
        </x-select>
        <x-field label="Nama Kelas" name="nama" :required="true" placeholder="mis. A" />
        <x-field label="Kuota" name="kuota" type="number" :required="true" value="40" />
        <x-field label="Rencana Pertemuan" name="jumlah_pertemuan_rencana" type="number" value="16" />
        <x-select label="Mode Kuliah" name="mode_kuliah" :required="true">
            <option value="offline" @selected(old('mode_kuliah', 'offline') === 'offline')>Offline</option>
            <option value="online" @selected(old('mode_kuliah') === 'online')>Online</option>
            <option value="campuran" @selected(old('mode_kuliah') === 'campuran')>Campuran</option>
        </x-select>
    </x-modal-form>

    <x-modal-form id="modal-dosen" title="Tambah Pengampu" subtitle="Total SKS diampu tidak boleh melebihi SKS mata kuliah." :action="'#'" lebar="480px">
        <x-select label="Dosen" name="dosen_id" :required="true" :span="true">
            <option value="">— Pilih dosen —</option>
            @foreach (\App\Models\Dosen::where('is_aktif', true)->orderBy('nama')->get() as $d)
                <option value="{{ $d->id }}">{{ $d->nama }} @if($d->nidn)({{ $d->nidn }})@endif</option>
            @endforeach
        </x-select>
        <x-field label="SKS Diampu" name="sks_diampu" type="number" :required="true" value="3" />
        <x-field label="Rencana Pertemuan" name="rencana_pertemuan" type="number" value="16" />
        <x-checkbox name="is_koordinator" :checked="false"><span style="font-weight: 600;">Koordinator kelas</span></x-checkbox>
    </x-modal-form>

    <x-modal-form id="modal-ujian" title="Jadwal Ujian" subtitle="UTS/UAS per kelas — muncul di kartu ujian mahasiswa." :action="'#'" lebar="480px">
        <x-select label="Jenis" name="jenis" :required="true">
            <option value="uts">UTS</option>
            <option value="uas">UAS</option>
        </x-select>
        <x-field label="Tanggal" name="tanggal" type="date" :required="true" />
        <x-field label="Jam Mulai" name="jam_mulai" type="time" :required="true" value="08:00" />
        <x-field label="Jam Selesai" name="jam_selesai" type="time" :required="true" value="10:00" />
        <x-select label="Ruang" name="ruang_id" :span="true">
            <option value="">— Tanpa ruang (online) —</option>
            @foreach (\App\Models\Ruang::where('is_aktif', true)->orderBy('kode')->get() as $r)
                <option value="{{ $r->id }}">{{ $r->kode }} (kap. {{ $r->kapasitas }})</option>
            @endforeach
        </x-select>
    </x-modal-form>

    <x-modal-form id="modal-jadwal" title="Tambah Jadwal" subtitle="Sistem menolak jadwal yang bentrok ruang atau dosen." :action="'#'" lebar="480px">
        <x-select label="Hari" name="hari" :required="true">
            @foreach ($hariLabel as $angka => $nama)
                <option value="{{ $angka }}">{{ $nama }}</option>
            @endforeach
        </x-select>
        <x-select label="Ruang" name="ruang_id">
            <option value="">— Tanpa ruang (online) —</option>
            @foreach (\App\Models\Ruang::where('is_aktif', true)->orderBy('kode')->get() as $r)
                <option value="{{ $r->id }}">{{ $r->kode }} (kap. {{ $r->kapasitas }})</option>
            @endforeach
        </x-select>
        <x-field label="Jam Mulai" name="jam_mulai" type="time" :required="true" value="08:00" />
        <x-field label="Jam Selesai" name="jam_selesai" type="time" :required="true" value="10:30" />
    </x-modal-form>
@endsection

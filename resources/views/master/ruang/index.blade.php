@extends('layouts.app')

@section('title', 'Gedung & Ruang')
@section('crumb-mid', 'Master Data')
@section('crumb-now', 'Gedung & Ruang')

@section('content')
    <x-page-header kicker="Master Data · Sarana" title="Gedung &" em="Ruang">
        <button class="btn-secondary" data-form="#modal-gedung" data-judul="Tambah Gedung">Tambah Gedung</button>
        <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Ruang">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Ruang
        </button>
    </x-page-header>

    <x-tabel title="Daftar Ruang" :paginator="$ruang">
        <x-slot:head>
            <th>Kode</th><th>Nama Ruang</th><th>Gedung</th><th>Kapasitas</th><th>Jenis</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($ruang as $r)
            <tr>
                <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $r->kode }}</td>
                <td style="font-weight: 600;">{{ $r->nama }}</td>
                <td>{{ $r->gedung->nama }}</td>
                <td class="mono">{{ $r->kapasitas }}</td>
                <td><span class="pill pill-info">{{ ucfirst($r->jenis) }}</span></td>
                <td><span class="pill {{ $r->is_aktif ? 'pill-ok' : 'pill-muted' }}">{{ $r->is_aktif ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Ruang"
                                data-action="{{ route('master.ruang.update', $r) }}" data-method="PUT"
                                data-f-gedung-id="{{ $r->gedung_id }}" data-f-kode="{{ $r->kode }}" data-f-nama="{{ $r->nama }}"
                                data-f-kapasitas="{{ $r->kapasitas }}" data-f-jenis="{{ $r->jenis }}" data-f-is-aktif="{{ $r->is_aktif ? 1 : 0 }}">Ubah</button>
                        <button class="btn-hapus" data-hapus="{{ route('master.ruang.destroy', $r) }}" data-nama="ruang {{ $r->kode }}">Hapus</button>
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Ruang">Tambah Ruang</button>
        </x-slot:kosong>
    </x-tabel>

    <div style="margin-top: 20px;" class="card">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;"><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Gedung</h3></div>
        <table class="tbl">
            <thead><tr><th>Kode</th><th>Nama</th><th>Lokasi</th><th>Jumlah Ruang</th><th class="th-kanan">Aksi</th></tr></thead>
            <tbody>
                @forelse ($gedung as $g)
                    <tr>
                        <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $g->kode }}</td>
                        <td style="font-weight: 600;">{{ $g->nama }}</td>
                        <td style="color: #5B6B7E;">{{ $g->lokasi ?? '—' }}</td>
                        <td>{{ $g->ruang()->count() }}</td>
                        <td class="td-kanan">
                            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                <button class="btn-ubah" data-form="#modal-gedung" data-judul="Ubah Gedung"
                                        data-action="{{ route('master.gedung.update', $g) }}" data-method="PUT"
                                        data-f-kode="{{ $g->kode }}" data-f-nama="{{ $g->nama }}" data-f-lokasi="{{ $g->lokasi }}">Ubah</button>
                                <button class="btn-hapus" data-hapus="{{ route('master.gedung.destroy', $g) }}" data-nama="gedung {{ $g->nama }}">Hapus</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align: center; color: #8594A6; padding: 30px;">Belum ada gedung — tambahkan dulu sebelum membuat ruang.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-modal-form title="Tambah Ruang" subtitle="Kapasitas dipakai untuk validasi kuota kelas saat penjadwalan." :action="route('master.ruang.store')" lebar="520px">
        <x-select label="Gedung" name="gedung_id" :required="true" :span="true">
            <option value="">— Pilih gedung —</option>
            @foreach ($gedung as $g)
                <option value="{{ $g->id }}" @selected(old('gedung_id') == $g->id)>{{ $g->nama }}</option>
            @endforeach
        </x-select>
        <x-field label="Kode Ruang" name="kode" :required="true" placeholder="mis. GA-101" />
        <x-field label="Nama Ruang" name="nama" :required="true" />
        <x-field label="Kapasitas" name="kapasitas" type="number" :required="true" value="40" />
        <x-select label="Jenis" name="jenis" :required="true">
            @foreach (['kelas' => 'Kelas', 'laboratorium' => 'Laboratorium', 'aula' => 'Aula', 'lainnya' => 'Lainnya'] as $nilai => $label)
                <option value="{{ $nilai }}" @selected(old('jenis', 'kelas') === $nilai)>{{ $label }}</option>
            @endforeach
        </x-select>
        <x-checkbox name="is_aktif"><span style="font-weight: 600;">Ruang aktif</span> — dapat dipakai untuk jadwal.</x-checkbox>
    </x-modal-form>

    <x-modal-form id="modal-gedung" title="Tambah Gedung" :action="route('master.gedung.store')" lebar="440px">
        <x-field label="Kode" name="kode" :required="true" placeholder="mis. GA" />
        <x-field label="Nama Gedung" name="nama" :required="true" />
        <x-field label="Lokasi" name="lokasi" :span="true" placeholder="Opsional" />
    </x-modal-form>
@endsection

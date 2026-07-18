@extends('layouts.app')

@section('title', 'Tarif & Jenis Biaya')
@section('crumb-mid', 'Keuangan')
@section('crumb-now', 'Tarif')

@section('content')
    <x-page-header kicker="Keuangan · Master" title="Tarif &" em="Jenis Biaya">
        <button class="btn-secondary" data-modal-open="#modal-jenis">Tambah Jenis Biaya</button>
        <button class="btn-primary" data-modal-open="#modal-tarif">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Tarif
        </button>
    </x-page-header>

    <x-tabel title="Daftar Tarif" sub="Saat generate tagihan, tarif paling spesifik yang dipakai: prodi+angkatan > prodi > angkatan > umum" :paginator="$tarif">
        <x-slot:head>
            <th>Jenis Biaya</th><th>Program Studi</th><th>Angkatan</th><th>Nominal</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($tarif as $t)
            <tr>
                <td>
                    <div style="font-weight: 600;">{{ $t->jenisBiaya->nama }}</div>
                    <div class="mono" style="font-size: 11px; color: #8594A6;">{{ $t->jenisBiaya->kode }}</div>
                </td>
                <td>{{ $t->programStudi?->nama ?? 'Semua prodi' }}</td>
                <td class="mono">{{ $t->angkatan ?? 'Semua' }}</td>
                <td class="mono" style="font-weight: 600;">Rp {{ number_format($t->nominal, 0, ',', '.') }}</td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        <button class="btn-ubah" data-form="#modal-ubah-tarif" data-judul="Ubah Nominal — {{ $t->jenisBiaya->nama }}"
                                data-action="{{ route('keuangan.tarif.update', $t) }}" data-method="PUT"
                                data-f-nominal="{{ $t->nominal }}">Ubah</button>
                        <button class="btn-hapus" data-hapus="{{ route('keuangan.tarif.destroy', $t) }}" data-nama="tarif {{ $t->jenisBiaya->nama }}">Hapus</button>
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <button class="btn-primary" data-modal-open="#modal-tarif">Tambah Tarif</button>
        </x-slot:kosong>
    </x-tabel>

    <div style="margin-top: 20px;" class="card">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;"><h3 style="font-size: 15px; font-weight: 600; margin: 0;">Jenis Biaya</h3></div>
        <table class="tbl">
            <thead><tr><th>Kode</th><th>Nama</th><th>Jumlah Tarif</th></tr></thead>
            <tbody>
                @forelse ($jenisBiaya as $jb)
                    <tr>
                        <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $jb->kode }}</td>
                        <td style="font-weight: 600;">{{ $jb->nama }}</td>
                        <td>{{ $jb->tarif_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" style="text-align: center; color: #8594A6; padding: 30px;">Belum ada jenis biaya — tambahkan dulu (mis. SPP, Praktikum).</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-modal-form id="modal-tarif" title="Tambah Tarif" subtitle="Kosongkan prodi/angkatan agar berlaku umum." :action="route('keuangan.tarif.store')" lebar="500px">
        <x-select label="Jenis Biaya" name="jenis_biaya_id" :required="true" :span="true">
            <option value="">— Pilih jenis biaya —</option>
            @foreach ($jenisBiaya as $jb)
                <option value="{{ $jb->id }}" @selected(old('jenis_biaya_id') == $jb->id)>{{ $jb->nama }}</option>
            @endforeach
        </x-select>
        <x-select label="Program Studi" name="program_studi_id">
            <option value="">Semua prodi</option>
            @foreach ($programStudi as $prodi)
                <option value="{{ $prodi->id }}" @selected(old('program_studi_id') == $prodi->id)>{{ $prodi->nama }}</option>
            @endforeach
        </x-select>
        <x-field label="Angkatan" name="angkatan" type="number" placeholder="Kosong = semua" />
        <x-field label="Nominal (Rp)" name="nominal" type="number" :required="true" :span="true" placeholder="mis. 6500000" />
    </x-modal-form>

    <x-modal-form id="modal-ubah-tarif" title="Ubah Nominal" :action="'#'" lebar="400px">
        <x-field label="Nominal (Rp)" name="nominal" type="number" :required="true" :span="true" />
    </x-modal-form>

    <x-modal-form id="modal-jenis" title="Tambah Jenis Biaya" :action="route('keuangan.jenis-biaya.store')" lebar="440px">
        <x-field label="Kode" name="kode" :required="true" placeholder="mis. SPP" />
        <x-field label="Nama" name="nama" :required="true" placeholder="mis. SPP Semester" />
    </x-modal-form>
@endsection

@extends('layouts.app')

@section('title', 'Periode Akademik')
@section('crumb-mid', 'Master Data')
@section('crumb-now', 'Periode')

@section('content')
    <x-page-header kicker="Master Data · Akademik" title="Periode" em="Akademik">
        <a href="{{ route('master.kalender-akademik.index') }}" class="btn-secondary">Kalender Akademik</a>
        <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Periode">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Tambah Periode
        </button>
    </x-page-header>

    <x-tabel title="Daftar Periode" sub="Hanya satu periode yang aktif pada satu waktu" :paginator="$periode">
        <x-slot:head>
            <th>Kode</th><th>Tahun Ajaran</th><th>Semester</th><th>Rentang</th><th>Kelas</th><th>Status</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($periode as $p)
            <tr>
                <td class="mono" style="font-weight: 600;">{{ $p->kode }}</td>
                <td>{{ $p->tahun_ajaran }}</td>
                <td>{{ ucfirst($p->semester) }}</td>
                <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $p->tanggal_mulai->format('d/m/Y') }} – {{ $p->tanggal_selesai->format('d/m/Y') }}</td>
                <td>{{ $p->kelas_kuliah_count }}</td>
                <td>
                    @if ($p->is_aktif)
                        <span class="pill pill-ok">Aktif</span>
                    @else
                        <form method="post" action="{{ route('master.periode.aktifkan', $p) }}" style="display: inline;">
                            @csrf @method('PATCH')
                            <button type="submit" class="pill pill-muted" style="border: none; cursor: pointer;" title="Jadikan periode aktif">Aktifkan</button>
                        </form>
                    @endif
                </td>
                <td class="td-kanan">
                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                        <button class="btn-ubah" data-form="#modal-form" data-judul="Ubah Periode"
                                data-action="{{ route('master.periode.update', $p) }}" data-method="PUT"
                                data-f-kode="{{ $p->kode }}" data-f-tahun-ajaran="{{ $p->tahun_ajaran }}" data-f-semester="{{ $p->semester }}"
                                data-f-tanggal-mulai="{{ $p->tanggal_mulai->format('Y-m-d') }}" data-f-tanggal-selesai="{{ $p->tanggal_selesai->format('Y-m-d') }}">Ubah</button>
                        <button class="btn-hapus" data-hapus="{{ route('master.periode.destroy', $p) }}" data-nama="periode {{ $p->kode }}">Hapus</button>
                    </div>
                </td>
            </tr>
        @endforeach
        <x-slot:kosong>
            <button class="btn-primary" data-form="#modal-form" data-judul="Tambah Periode">Tambah Periode</button>
        </x-slot:kosong>
    </x-tabel>

    <x-modal-form title="Tambah Periode" subtitle="Kode mengikuti format PDDIKTI: 4 digit tahun + 1 (ganjil) / 2 (genap) / 3 (antara)." :action="route('master.periode.store')" lebar="520px">
        <x-field label="Kode Periode" name="kode" :required="true" placeholder="mis. 20261" />
        <x-field label="Tahun Ajaran" name="tahun_ajaran" :required="true" placeholder="mis. 2026/2027" />
        <x-select label="Semester" name="semester" :required="true">
            <option value="ganjil" @selected(old('semester', 'ganjil') === 'ganjil')>Ganjil</option>
            <option value="genap" @selected(old('semester') === 'genap')>Genap</option>
            <option value="antara" @selected(old('semester') === 'antara')>Antara</option>
        </x-select>
        <div></div>
        <x-field label="Tanggal Mulai" name="tanggal_mulai" type="date" :required="true" />
        <x-field label="Tanggal Selesai" name="tanggal_selesai" type="date" :required="true" />
    </x-modal-form>
@endsection

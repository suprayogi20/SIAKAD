@extends('layouts.app')

@section('title', 'MBKM')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'MBKM')

@php
    $labelJenis = [
        'pertukaran_pelajar' => 'Pertukaran Pelajar', 'magang' => 'Magang/Praktik Kerja',
        'asistensi_mengajar' => 'Asistensi Mengajar', 'penelitian' => 'Penelitian/Riset',
        'proyek_kemanusiaan' => 'Proyek Kemanusiaan', 'wirausaha' => 'Kegiatan Wirausaha',
        'studi_independen' => 'Studi/Proyek Independen', 'membangun_desa' => 'Membangun Desa/KKN Tematik',
        'lainnya' => 'Lainnya',
    ];
    $labelStatus = [
        'diajukan' => ['Menunggu Persetujuan', 'pill-warn'], 'disetujui' => ['Disetujui', 'pill-info'],
        'ditolak' => ['Ditolak', 'pill-danger'], 'selesai' => ['Selesai', 'pill-ok'], 'dibatalkan' => ['Dibatalkan', 'pill-muted'],
    ];
@endphp

@section('content')
    <x-page-header kicker="Akademik · Merdeka Belajar Kampus Merdeka" title="Kegiatan" em="MBKM">
        @if ($periode)
            <button class="btn-primary" data-modal-open="#modal-ajukan">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Ajukan Kegiatan
            </button>
        @endif
    </x-page-header>

    @unless ($periode)
        <div class="flash flash-gagal"><span class="ikon">!</span><span style="flex: 1;">Belum ada periode aktif — pengajuan kegiatan MBKM belum bisa dilakukan.</span></div>
    @endunless

    <div class="card" style="overflow: hidden;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Riwayat Kegiatan</h3>
            <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">SKS yang sudah dikonversi otomatis masuk transkrip</div>
        </div>
        @if ($kegiatan->isEmpty())
            <div style="padding: 50px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada kegiatan MBKM yang diajukan.</div>
        @else
            <table class="tbl">
                <thead><tr><th>Jenis</th><th>Judul &amp; Mitra</th><th>Periode</th><th>SKS</th><th>Status</th><th class="th-kanan">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($kegiatan as $k)
                        <tr>
                            <td style="font-size: 12.5px;">{{ $labelJenis[$k->jenis] }}</td>
                            <td>
                                <div style="font-weight: 600; font-size: 13.5px;">{{ $k->judul }}</div>
                                <div style="font-size: 11.5px; color: #8594A6;">{{ $k->mitra }}{{ $k->dosenPembimbing ? ' · Pembimbing: '.$k->dosenPembimbing->nama : '' }}</div>
                                @if ($k->catatan_pembimbing)<div style="font-size: 11.5px; color: #C0392B; margin-top: 2px;">Catatan: {{ $k->catatan_pembimbing }}</div>@endif
                            </td>
                            <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $k->periode->kode }}</td>
                            <td class="mono">{{ $k->sks_diajukan }}</td>
                            <td>
                                <span class="pill {{ $labelStatus[$k->status][1] }}">{{ $labelStatus[$k->status][0] }}</span>
                                @if ($k->status === 'selesai')
                                    <div style="font-size: 11px; color: #5B6B7E; margin-top: 3px;">{{ $k->mataKuliahKonversi?->kode }} · {{ $k->nilai_status === 'lulus' ? 'Lulus' : 'Tidak Lulus' }}</div>
                                @endif
                            </td>
                            <td class="td-kanan">
                                @if ($k->status === 'diajukan')
                                    <form method="post" action="{{ route('mbkm.batal', $k) }}" onsubmit="return confirm('Batalkan pengajuan ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-hapus">Batalkan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($periode)
        <x-modal-form id="modal-ajukan" title="Ajukan Kegiatan MBKM" subtitle="Kegiatan akan ditinjau dosen wali sebelum berjalan." :action="route('mbkm.store')" lebar="620px">
            <x-select label="Jenis Kegiatan" name="jenis" :required="true" :span="true">
                @foreach ($labelJenis as $nilai => $label)
                    @if ($nilai !== 'lainnya')<option value="{{ $nilai }}">{{ $label }}</option>@endif
                @endforeach
                <option value="lainnya">Lainnya</option>
            </x-select>
            <x-field label="Judul Kegiatan" name="judul" :required="true" :span="true" placeholder="mis. Magang Analis Kredit di Bank Syariah X" />
            <x-field label="Mitra / Institusi" name="mitra" :required="true" placeholder="Nama perusahaan/institusi/desa" />
            <x-field label="Lokasi" name="lokasi" placeholder="Opsional" />
            <x-field label="Tanggal Mulai" name="tanggal_mulai" type="date" :required="true" />
            <x-field label="Tanggal Selesai" name="tanggal_selesai" type="date" :required="true" />
            <x-field label="SKS Diajukan" name="sks_diajukan" type="number" :required="true" placeholder="1–24" />
            <x-select label="Dosen Pembimbing" name="dosen_pembimbing_id" :span="true">
                <option value="">— Belum ditentukan —</option>
                @foreach ($dosen as $d)
                    <option value="{{ $d->id }}">{{ $d->nama }}</option>
                @endforeach
            </x-select>
            <x-textarea label="Deskripsi" name="deskripsi" :span="true" rows="3" placeholder="Ringkasan kegiatan yang akan dilakukan" />
        </x-modal-form>
    @endif
@endsection

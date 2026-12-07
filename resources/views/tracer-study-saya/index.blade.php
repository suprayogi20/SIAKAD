@extends('layouts.app')

@section('title', 'Tracer Study')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Tracer Study')

@php
    $labelStatusKerja = [
        'bekerja_penuh_waktu' => 'Bekerja Penuh Waktu', 'bekerja_paruh_waktu' => 'Bekerja Paruh Waktu/Lepas',
        'wiraswasta' => 'Wiraswasta', 'melanjutkan_studi' => 'Melanjutkan Studi',
        'belum_bekerja_mencari' => 'Belum Bekerja — Sedang Mencari', 'belum_bekerja_tidak_mencari' => 'Belum Bekerja — Tidak Mencari',
    ];
    $labelKesesuaian = [
        'sangat_sesuai' => 'Sangat Sesuai', 'sesuai' => 'Sesuai', 'cukup_sesuai' => 'Cukup Sesuai',
        'kurang_sesuai' => 'Kurang Sesuai', 'tidak_sesuai' => 'Tidak Sesuai',
    ];
    $butuhInstansi = fn ($status) => in_array($status, ['bekerja_penuh_waktu', 'bekerja_paruh_waktu', 'wiraswasta'], true);
@endphp

@section('content')
    <x-page-header kicker="Akademik · Alumni" title="Tracer" em="Study">
        @if ($tahunBelumDiisi->isNotEmpty())
            <button class="btn-primary" data-modal-open="#modal-isi">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg> Isi Tracer Study
            </button>
        @endif
    </x-page-header>

    <div class="card" style="padding: 16px 20px; margin-bottom: 22px; background: #EAF0F7;">
        <div style="font-size: 13px; line-height: 1.6;">Data ini membantu kampus memantau keterserapan lulusan di dunia kerja — dipakai untuk evaluasi kurikulum dan laporan akreditasi. Pengisian bersifat sukarela, dan bisa diperbarui kapan saja.</div>
    </div>

    @if ($tahunBelumDiisi->isNotEmpty())
        <div class="card" style="display: flex; align-items: center; gap: 12px; padding: 12px 16px; margin-bottom: 20px; background: #FEF1E6; border-color: #F5D9BE;">
            <span style="flex: none; width: 22px; height: 22px; border-radius: 50%; display: grid; place-items: center; font-weight: 700; font-size: 12px; color: #fff; background: #DD650F;">!</span>
            <span style="flex: 1; font-size: 13.5px; color: #7A3E0E;">Anda belum mengisi tracer study untuk tahun: <b>{{ $tahunBelumDiisi->implode(', ') }}</b>.</span>
        </div>
    @endif

    <div class="card" style="overflow: hidden;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Riwayat Pengisian</h3>
        </div>
        @if ($riwayat->isEmpty())
            <div style="padding: 50px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada data tracer study — klik "Isi Tracer Study" untuk memulai.</div>
        @else
            <table class="tbl">
                <thead><tr><th>Tahun</th><th>Status</th><th>Instansi &amp; Jabatan</th><th>Kesesuaian Bidang</th><th>Masa Tunggu</th></tr></thead>
                <tbody>
                    @foreach ($riwayat as $r)
                        <tr>
                            <td class="mono">{{ $r->tahun_survei }}</td>
                            <td><span class="pill {{ $butuhInstansi($r->status_kerja) ? 'pill-ok' : 'pill-muted' }}">{{ $labelStatusKerja[$r->status_kerja] }}</span></td>
                            <td style="font-size: 12.5px;">{{ $r->nama_instansi ?? '—' }}{{ $r->jabatan ? ' · '.$r->jabatan : '' }}</td>
                            <td style="font-size: 12.5px;">{{ $r->kesesuaian_bidang ? $labelKesesuaian[$r->kesesuaian_bidang] : '—' }}</td>
                            <td class="mono" style="font-size: 12.5px;">{{ $r->waktu_tunggu_bulan !== null ? $r->waktu_tunggu_bulan.' bulan' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($tahunBelumDiisi->isNotEmpty())
        <x-modal-form id="modal-isi" title="Isi Tracer Study" subtitle="Jawaban Anda membantu evaluasi kurikulum dan laporan akreditasi." :action="route('tracer-study.store')" lebar="640px">
            <x-select label="Tahun Survei" name="tahun_survei" :required="true">
                @foreach ($tahunBelumDiisi as $tahun)
                    <option value="{{ $tahun }}">{{ $tahun }}</option>
                @endforeach
            </x-select>
            <x-select label="Status Saat Ini" name="status_kerja" :required="true">
                @foreach ($labelStatusKerja as $nilai => $label)
                    <option value="{{ $nilai }}">{{ $label }}</option>
                @endforeach
            </x-select>
            <x-field label="Nama Instansi" name="nama_instansi" placeholder="Bila bekerja/wiraswasta" />
            <x-field label="Bidang Usaha/Instansi" name="bidang_instansi" placeholder="mis. Perbankan Syariah" />
            <x-field label="Jabatan" name="jabatan" placeholder="mis. Staf Analis" />
            <x-select label="Kesesuaian Bidang Kerja" name="kesesuaian_bidang">
                <option value="">— Tidak relevan —</option>
                @foreach ($labelKesesuaian as $nilai => $label)
                    <option value="{{ $nilai }}">{{ $label }}</option>
                @endforeach
            </x-select>
            <x-field label="Masa Tunggu Kerja Pertama (bulan)" name="waktu_tunggu_bulan" type="number" placeholder="Sejak yudisium" />
            <x-field label="Tanggal Mulai Kerja" name="tanggal_mulai_kerja" type="date" />
            <x-field label="Gaji Pertama (Rp/bulan)" name="gaji_pertama" type="number" placeholder="Opsional" />
            <x-field label="Email Kontak Terkini" name="email_kontak" type="email" />
            <x-field label="No. HP Kontak Terkini" name="hp_kontak" />
            <x-textarea label="Saran untuk Almamater" name="saran_almamater" :span="true" rows="3" placeholder="Opsional" />
        </x-modal-form>
    @endif
@endsection

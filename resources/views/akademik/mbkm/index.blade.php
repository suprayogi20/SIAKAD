@extends('layouts.app')

@section('title', 'Konversi MBKM')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Konversi MBKM')

@php
    $labelJenis = [
        'pertukaran_pelajar' => 'Pertukaran Pelajar', 'magang' => 'Magang/Praktik Kerja',
        'asistensi_mengajar' => 'Asistensi Mengajar', 'penelitian' => 'Penelitian/Riset',
        'proyek_kemanusiaan' => 'Proyek Kemanusiaan', 'wirausaha' => 'Kegiatan Wirausaha',
        'studi_independen' => 'Studi/Proyek Independen', 'membangun_desa' => 'Membangun Desa/KKN Tematik',
        'lainnya' => 'Lainnya',
    ];
@endphp

@section('content')
    <x-page-header kicker="Akademik · MBKM" title="Konversi" em="SKS &amp; Nilai" />

    @if ($mataKuliah->isEmpty())
        <div class="flash flash-gagal"><span class="ikon">!</span><span style="flex: 1;">Belum ada mata kuliah bermetode "lulus/tidak lulus" — tambahkan dulu di halaman Mata Kuliah sebelum bisa mengonversi kegiatan MBKM.</span></div>
    @endif

    <div class="card" style="overflow: hidden; margin-bottom: 22px;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Menunggu Konversi</h3>
            <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">Kegiatan yang sudah disetujui dosen wali — pilih mata kuliah &amp; nilai untuk masuk transkrip</div>
        </div>
        @if ($menunggu->isEmpty())
            <div style="padding: 40px 20px; text-align: center; color: #8594A6; font-size: 13px;">Tidak ada kegiatan yang menunggu konversi.</div>
        @else
            <table class="tbl">
                <thead><tr><th>Mahasiswa</th><th>Jenis &amp; Judul</th><th>Periode</th><th>SKS Diajukan</th><th class="th-kanan">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($menunggu as $k)
                        <tr>
                            <td>
                                <div style="font-weight: 600; font-size: 13px;">{{ $k->mahasiswa->nama }}</div>
                                <div class="mono" style="font-size: 11.5px; color: #8594A6;">{{ $k->mahasiswa->nim }} · {{ $k->mahasiswa->programStudi->nama }}</div>
                            </td>
                            <td>
                                <div style="font-size: 12.5px; font-weight: 500;">{{ $labelJenis[$k->jenis] }}</div>
                                <div style="font-size: 12px; color: #5B6B7E;">{{ $k->judul }} · {{ $k->mitra }}</div>
                            </td>
                            <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $k->periode->kode }}</td>
                            <td class="mono">{{ $k->sks_diajukan }}</td>
                            <td class="td-kanan">
                                <button class="btn-primary" style="padding: 7px 14px; font-size: 12.5px;" data-modal-open="#modal-konversi-{{ $k->id }}" @if($mataKuliah->isEmpty()) disabled @endif>Konversi</button>
                            </td>
                        </tr>

                        <div id="modal-konversi-{{ $k->id }}" class="modal-backdrop" style="align-items: center;">
                            <div class="modal-card" style="max-width: 520px;">
                                <div style="padding: 22px 24px 16px; border-bottom: 1px solid #EEECE4;">
                                    <h3 style="font-size: 19px; font-weight: 600; margin: 0 0 4px;">Konversi ke Transkrip</h3>
                                    <p style="margin: 0; font-size: 13px; color: #5B6B7E;">{{ $k->mahasiswa->nama }} — {{ $k->judul }} ({{ $k->sks_diajukan }} SKS)</p>
                                </div>
                                <form method="post" action="{{ route('akademik.mbkm.konversi', $k) }}">
                                    @csrf
                                    <div style="padding: 20px 24px; display: flex; flex-direction: column; gap: 14px;">
                                        <div>
                                            <label class="lbl">Mata Kuliah Konversi <span class="wajib">*</span></label>
                                            <select name="mata_kuliah_id" required class="fld">
                                                <option value="">— Pilih mata kuliah —</option>
                                                @foreach ($mataKuliah as $mk)
                                                    <option value="{{ $mk->id }}">{{ $mk->kode }} — {{ $mk->nama }} ({{ $mk->sks_total }} SKS, {{ $mk->kurikulum->programStudi->nama }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="lbl">Hasil <span class="wajib">*</span></label>
                                            <select name="nilai_status" required class="fld">
                                                <option value="lulus">Lulus</option>
                                                <option value="tidak_lulus">Tidak Lulus</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div style="display: flex; justify-content: flex-end; gap: 10px; padding: 16px 24px; border-top: 1px solid #EEECE4;">
                                        <button type="button" data-modal-close class="btn-secondary">Batal</button>
                                        <button type="submit" class="btn-primary">Simpan Konversi</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card" style="overflow: hidden;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Riwayat Konversi</h3>
        </div>
        @if ($selesai->isEmpty())
            <div style="padding: 30px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada kegiatan yang dikonversi.</div>
        @else
            <table class="tbl">
                <thead><tr><th>Mahasiswa</th><th>Kegiatan</th><th>MK Konversi</th><th>Periode</th><th>Hasil</th></tr></thead>
                <tbody>
                    @foreach ($selesai as $k)
                        <tr>
                            <td style="font-size: 12.5px;">{{ $k->mahasiswa->nama }}</td>
                            <td style="font-size: 12.5px;">{{ $k->judul }}</td>
                            <td class="mono" style="font-size: 12px;">{{ $k->mataKuliahKonversi?->kode }}</td>
                            <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $k->periode->kode }}</td>
                            <td><span class="pill {{ $k->nilai_status === 'lulus' ? 'pill-ok' : 'pill-danger' }}">{{ $k->nilai_status === 'lulus' ? 'Lulus' : 'Tidak Lulus' }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection

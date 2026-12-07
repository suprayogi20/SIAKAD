@extends('layouts.app')

@section('title', 'Persetujuan MBKM')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Persetujuan MBKM')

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
    $menunggu = $kegiatan->where('status', 'diajukan');
    $riwayat = $kegiatan->whereNotIn('status', ['diajukan']);
@endphp

@section('content')
    <x-page-header kicker="Akademik · Perwalian" title="Persetujuan" em="MBKM" />

    <div class="card" style="overflow: hidden; margin-bottom: 22px;">
        <div style="padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Menunggu Persetujuan</h3>
            <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ $menunggu->count() }} kegiatan dari mahasiswa perwalian Anda</div>
        </div>
        @if ($menunggu->isEmpty())
            <div style="padding: 40px 20px; text-align: center; color: #8594A6; font-size: 13px;">Tidak ada kegiatan yang menunggu persetujuan.</div>
        @else
            <table class="tbl">
                <thead><tr><th>Mahasiswa</th><th>Jenis &amp; Judul</th><th>Mitra</th><th>Periode</th><th>SKS</th><th class="th-kanan">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($menunggu as $k)
                        <tr>
                            <td><div style="font-weight: 600; font-size: 13px;">{{ $k->mahasiswa->nama }}</div><div class="mono" style="font-size: 11.5px; color: #8594A6;">{{ $k->mahasiswa->nim }}</div></td>
                            <td>
                                <div style="font-size: 12.5px; font-weight: 500;">{{ $labelJenis[$k->jenis] }}</div>
                                <div style="font-size: 12px; color: #5B6B7E;">{{ $k->judul }}</div>
                            </td>
                            <td style="font-size: 12.5px;">{{ $k->mitra }}</td>
                            <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $k->periode->kode }}</td>
                            <td class="mono">{{ $k->sks_diajukan }}</td>
                            <td class="td-kanan">
                                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                    <button class="btn-hapus" style="color: #C0392B;" data-modal-open="#modal-tolak-{{ $k->id }}">Tolak</button>
                                    <form method="post" action="{{ route('mbkm-persetujuan.setujui', $k) }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="btn-ubah">Setujui</button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <div id="modal-tolak-{{ $k->id }}" class="modal-backdrop" style="align-items: center;">
                            <div class="modal-card" style="max-width: 480px;">
                                <div style="padding: 22px 24px 16px; border-bottom: 1px solid #EEECE4;">
                                    <h3 style="font-size: 19px; font-weight: 600; margin: 0 0 4px;">Tolak Kegiatan MBKM</h3>
                                    <p style="margin: 0; font-size: 13px; color: #5B6B7E;">{{ $k->mahasiswa->nama }} — {{ $k->judul }}</p>
                                </div>
                                <form method="post" action="{{ route('mbkm-persetujuan.tolak', $k) }}">
                                    @csrf @method('PATCH')
                                    <div style="padding: 20px 24px;">
                                        <label class="lbl">Alasan penolakan <span class="wajib">*</span></label>
                                        <textarea name="catatan_pembimbing" rows="4" required class="fld" placeholder="mis. Mitra belum bekerja sama resmi dengan kampus…"></textarea>
                                    </div>
                                    <div style="display: flex; justify-content: flex-end; gap: 10px; padding: 16px 24px; border-top: 1px solid #EEECE4;">
                                        <button type="button" data-modal-close class="btn-secondary">Batal</button>
                                        <button type="submit" class="btn-danger">Tolak Kegiatan</button>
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
            <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Riwayat</h3>
        </div>
        @if ($riwayat->isEmpty())
            <div style="padding: 30px 20px; text-align: center; color: #8594A6; font-size: 13px;">Belum ada riwayat.</div>
        @else
            <table class="tbl">
                <thead><tr><th>Mahasiswa</th><th>Judul</th><th>Periode</th><th>Status</th></tr></thead>
                <tbody>
                    @foreach ($riwayat as $k)
                        <tr>
                            <td style="font-size: 12.5px;">{{ $k->mahasiswa->nama }}</td>
                            <td style="font-size: 12.5px;">{{ $k->judul }}</td>
                            <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $k->periode->kode }}</td>
                            <td><span class="pill {{ $labelStatus[$k->status][1] }}">{{ $labelStatus[$k->status][0] }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection

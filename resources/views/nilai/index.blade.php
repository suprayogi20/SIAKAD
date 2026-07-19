@extends('layouts.app')

@section('title', 'Kelas Saya')
@section('crumb-mid', 'Pengajaran')
@section('crumb-now', 'Kelas & Input Nilai')

@section('content')
    <x-page-header kicker="Pengajaran · Perkuliahan" title="Kelas" em="Saya" />

    <div class="card" style="overflow: hidden;">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4; gap: 16px; flex-wrap: wrap;">
            <div>
                <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Kelas Diampu</h3>
                <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ $kelas->count() }} kelas</div>
            </div>
            <form method="get">
                <select name="periode_id" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; cursor: pointer;">
                    @foreach ($periode as $p)
                        <option value="{{ $p->id }}" @selected($periodeId == $p->id)>{{ $p->kode }} {{ $p->is_aktif ? '· aktif' : '' }}</option>
                    @endforeach
                </select>
            </form>
        </div>
        @if ($kelas->isEmpty())
            <div style="padding: 50px 20px; text-align: center; color: #8594A6; font-size: 13px;">Anda tidak mengampu kelas pada periode ini.</div>
        @else
            <table class="tbl">
                <thead><tr><th>Kode</th><th>Mata Kuliah</th><th>Kelas</th><th>SKS</th><th>Peserta</th><th>Komponen</th><th>Progres Nilai</th><th class="th-kanan">Aksi</th></tr></thead>
                <tbody>
                    @foreach ($kelas as $k)
                        <tr>
                            <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $k->mataKuliah->kode }}</td>
                            <td>
                                <div style="font-weight: 600;">{{ $k->mataKuliah->nama }}</div>
                                <div style="font-size: 11.5px; color: #8594A6;">{{ $k->programStudi->nama }}</div>
                            </td>
                            <td><span class="pill pill-info mono">{{ $k->nama }}</span></td>
                            <td class="mono">{{ $k->mataKuliah->sks_total }}</td>
                            <td class="mono">{{ $k->jumlah_aktif }}</td>
                            <td>
                                @if ($k->mataKuliah->metode_penilaian === 'lulus_gagal')
                                    <span class="pill pill-warn">Lulus/Gagal</span>
                                @elseif ($k->komponenNilai->isEmpty())
                                    <span class="pill pill-danger">Belum diatur</span>
                                @else
                                    <span class="pill pill-ok">{{ $k->komponenNilai->count() }} komponen</span>
                                @endif
                            </td>
                            <td>
                                <span class="pill {{ $k->jumlah_dinilai >= $k->jumlah_aktif && $k->jumlah_aktif > 0 ? 'pill-ok' : 'pill-muted' }} mono">{{ $k->jumlah_dinilai }}/{{ $k->jumlah_aktif }}</span>
                            </td>
                            <td class="td-kanan">
                                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                    <a href="{{ route('presensi.index', $k) }}" class="btn-ubah" style="background: #FEF1E6; color: #DD650F;">Presensi & BAP</a>
                                    <a href="{{ route('nilai.show', $k) }}" class="btn-ubah">Kelola Nilai</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection

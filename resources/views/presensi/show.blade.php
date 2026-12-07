@extends('layouts.app')

@section('title', 'Isi Presensi')
@section('crumb-mid', 'Pengajaran')
@section('crumb-now', 'Presensi Pertemuan '.$pertemuan->pertemuan_ke)

@section('content')
    <x-page-header kicker="Pengajaran · Pertemuan ke-{{ $pertemuan->pertemuan_ke }} · {{ $pertemuan->tanggal->format('d/m/Y') }}" :title="$kelas->mataKuliah->nama" em="{{ $kelas->nama }}">
        <a href="{{ route('presensi.index', $kelas) }}" class="btn-secondary">← Daftar Pertemuan</a>
    </x-page-header>

    <div style="display: grid; grid-template-columns: {{ $rps ? '1fr 1fr' : '1fr' }}; gap: 16px; margin-bottom: 20px;">
        @if ($rps)
            <div class="card" style="padding: 14px 20px; background: #FCFBF7;">
                <div style="font-size: 11px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: #8594A6; margin-bottom: 4px;">Rencana (RPS)</div>
                <div style="font-size: 13.5px; line-height: 1.6;">{{ $rps->bahan_kajian }}</div>
                @if ($rps->cpmk)<div style="font-size: 12px; color: #5B6B7E; margin-top: 6px;">CPMK: {{ $rps->cpmk->kode }} — {{ $rps->cpmk->deskripsi }}</div>@endif
            </div>
        @endif
        <div class="card" style="padding: 14px 20px;">
            <div style="font-size: 11px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: #8594A6; margin-bottom: 4px;">Realisasi (Materi BAP)</div>
            <div style="font-size: 13.5px; line-height: 1.6;">{{ $pertemuan->materi }}</div>
        </div>
    </div>

    <form method="post" action="{{ route('presensi.simpan', [$kelas, $pertemuan]) }}">
        @csrf
        <div class="card" style="overflow: hidden;">
            <div style="display: flex; align-items: center; justify-content: space-between; padding: 16px 20px 14px; border-bottom: 1px solid #EEECE4;">
                <div>
                    <h3 style="font-size: 15px; font-weight: 600; margin: 0;">Presensi Mahasiswa</h3>
                    <div style="font-size: 12px; color: #5B6B7E; margin-top: 2px;">{{ $peserta->count() }} peserta — default hadir</div>
                </div>
                <button type="submit" class="btn-primary">Simpan Presensi</button>
            </div>
            <table class="tbl">
                <thead><tr><th>NIM</th><th>Nama</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Alpa</th></tr></thead>
                <tbody>
                    @foreach ($peserta as $d)
                        @php $statusSaatIni = $d->presensi->first()?->status ?? 'hadir'; @endphp
                        <tr>
                            <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $d->krs->mahasiswa->nim }}</td>
                            <td style="font-weight: 600;">{{ $d->krs->mahasiswa->nama }}</td>
                            @foreach (['hadir', 'izin', 'sakit', 'alpa'] as $status)
                                <td>
                                    <input type="radio" name="status[{{ $d->id }}]" value="{{ $status }}"
                                           @checked($statusSaatIni === $status)
                                           style="width: 17px; height: 17px; accent-color: {{ $status === 'hadir' ? '#2B8759' : ($status === 'alpa' ? '#C0392B' : '#DD650F') }}; cursor: pointer;">
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </form>
@endsection

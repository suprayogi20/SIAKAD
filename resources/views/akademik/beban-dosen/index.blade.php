@extends('layouts.app')

@section('title', 'Beban Dosen')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Beban Dosen')

@section('content')
    <x-page-header kicker="Akademik · Perkuliahan" title="Beban" em="Mengajar">
        <a href="{{ route('akademik.kelas.index') }}" class="btn-secondary">← Kelas & Jadwal</a>
    </x-page-header>

    <x-tabel title="Rekap Beban Mengajar per Dosen" :paginator="$beban">
        <x-slot:filter>
            <select name="periode_id" onchange="this.form.submit()" style="padding: 9px 12px; border-radius: 8px; background: #fff; border: 1px solid #E4E2DB; font-size: 12.5px; font-weight: 500; cursor: pointer;">
                @foreach ($periode as $p)
                    <option value="{{ $p->id }}" @selected($periodeId == $p->id)>{{ $p->kode }} {{ $p->is_aktif ? '· aktif' : '' }}</option>
                @endforeach
            </select>
        </x-slot:filter>
        <x-slot:head>
            <th>NIDN</th><th>Nama Dosen</th><th>Homebase</th><th>Jumlah Kelas</th><th>Total SKS</th><th>Beban</th>
        </x-slot:head>
        @foreach ($beban as $d)
            @php $sks = (float) ($d->total_sks ?? 0); @endphp
            <tr>
                <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $d->nidn ?? '—' }}</td>
                <td style="font-weight: 600;">{{ $d->nama }}</td>
                <td>{{ $d->programStudi?->nama ?? '—' }}</td>
                <td class="mono">{{ $d->jumlah_kelas }}</td>
                <td class="mono" style="font-weight: 600;">{{ rtrim(rtrim(number_format($sks, 1), '0'), '.') }}</td>
                <td>
                    @if ($sks === 0.0)
                        <span class="pill pill-muted">Belum ada</span>
                    @elseif ($sks <= 12)
                        <span class="pill pill-ok">Normal</span>
                    @elseif ($sks <= 16)
                        <span class="pill pill-warn">Padat</span>
                    @else
                        <span class="pill pill-danger">Berlebih</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-tabel>
@endsection

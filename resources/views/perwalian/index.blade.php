@extends('layouts.app')

@section('title', 'Perwalian')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Perwalian')

@php
    $statusKrs = [
        'draft' => ['Draft', 'pill-muted'],
        'diajukan' => ['Menunggu Persetujuan', 'pill-warn'],
        'disetujui' => ['Disetujui', 'pill-ok'],
        'revisi' => ['Perlu Revisi', 'pill-danger'],
    ];
@endphp

@section('content')
    <x-page-header kicker="Akademik · Perwalian" title="Mahasiswa" em="Perwalian" />

    <x-tabel title="Anak Wali" :sub="$periode ? 'Status KRS periode '.$periode->kode : 'Belum ada periode aktif'" :paginator="$anakWali">
        <x-slot:head>
            <th>NIM</th><th>Nama Mahasiswa</th><th>Program Studi</th><th>Angkatan</th><th>Status KRS</th><th class="th-kanan">Aksi</th>
        </x-slot:head>
        @foreach ($anakWali as $m)
            @php $krs = $m->krs->first(); @endphp
            <tr>
                <td class="mono" style="font-size: 12px; color: #5B6B7E;">{{ $m->nim }}</td>
                <td style="font-weight: 600;">{{ $m->nama }}</td>
                <td>{{ $m->programStudi->nama }}</td>
                <td class="mono">{{ $m->angkatan }}</td>
                <td>
                    @if ($krs)
                        <span class="pill {{ $statusKrs[$krs->status][1] }}">{{ $statusKrs[$krs->status][0] }}</span>
                    @else
                        <span class="pill pill-muted">Belum mengisi</span>
                    @endif
                </td>
                <td class="td-kanan">
                    @if ($krs)
                        <a href="{{ route('perwalian.show', $krs) }}" class="btn-ubah">Tinjau KRS</a>
                    @else
                        <span style="color: #8594A6; font-size: 12px;">—</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </x-tabel>
@endsection

@extends('layouts.app')

@section('title', 'Jadwal Mengajar')
@section('crumb-mid', 'Pengajaran')
@section('crumb-now', 'Jadwal Mengajar')

@section('content')
    <x-page-header kicker="Pengajaran · {{ $periode?->kode ?? 'Tanpa periode' }}" title="Jadwal" em="Mengajar" />

    @include('jadwal.partial-hari', [
        'jadwalPerHari' => $jadwalPerHari,
        'tampilkanProdi' => true,
        'pesanKosong' => $periode
            ? 'Belum ada jadwal mengajar pada periode ini.'
            : 'Belum ada periode akademik aktif.',
    ])
@endsection

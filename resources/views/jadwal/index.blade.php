@extends('layouts.app')

@section('title', 'Jadwal Kuliah')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Jadwal Kuliah')

@section('content')
    <x-page-header kicker="Akademik · {{ $periode?->kode ?? 'Tanpa periode' }}" title="Jadwal" em="Kuliah" />

    @include('jadwal.partial-hari', [
        'jadwalPerHari' => $jadwalPerHari,
        'pesanKosong' => $periode
            ? 'Belum ada jadwal — isi KRS terlebih dahulu atau tunggu jadwal kelas ditetapkan.'
            : 'Belum ada periode akademik aktif.',
    ])
@endsection

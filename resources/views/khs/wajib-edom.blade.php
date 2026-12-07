@extends('layouts.app')

@section('title', 'Nilai & Transkrip')
@section('crumb-mid', 'Akademik')
@section('crumb-now', 'Nilai & Transkrip')

@section('content')
    <x-page-header kicker="Akademik · Hasil Studi" title="Nilai &" em="Transkrip" />

    <div class="card" style="padding: 50px 30px; text-align: center;">
        <div style="width: 60px; height: 60px; margin: 0 auto 18px; border-radius: 50%; background: #FEF1E6; display: grid; place-items: center; color: #DD650F;">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
        </div>
        <div style="font-size: 18px; font-weight: 600; letter-spacing: -.01em; margin-bottom: 8px;">Isi Evaluasi Dosen (EDOM) Dulu</div>
        <p style="margin: 0 auto 20px; font-size: 13.5px; color: #5B6B7E; max-width: 46ch; line-height: 1.6;">Nilai &amp; transkrip baru bisa dilihat setelah Anda mengisi evaluasi dosen untuk seluruh kelas yang pernah diambil. Jawaban Anda anonim.</p>
        <div style="display: flex; flex-direction: column; gap: 6px; max-width: 320px; margin: 0 auto 24px; text-align: left;">
            @foreach ($periodeBelumEdom as $periode)
                <div style="font-size: 12.5px; color: #5B6B7E;">— {{ ucfirst($periode->semester) }} {{ $periode->tahun_ajaran }} ({{ $periode->kode }})</div>
            @endforeach
        </div>
        <a href="{{ route('edom.index') }}" class="btn-primary">Isi Evaluasi Sekarang</a>
    </div>
@endsection
